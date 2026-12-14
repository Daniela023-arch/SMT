#!/usr/bin/env bash
set -Eeuo pipefail

# Instalado fuera del checkout, propiedad de root, ejecutado como ubuntu por SSM.
repo=/home/ubuntu/SMT
revision=${1:-}
[[ "$revision" =~ ^[0-9a-f]{40}$ ]] || { echo 'Revisión inválida.' >&2; exit 2; }
cd "$repo"
exec 9>/tmp/multiverse-deploy.lock
flock -n 9 || { echo 'Ya hay una actualización en proceso.' >&2; exit 1; }
[[ "$(git branch --show-current)" == main ]] || { echo 'La carpeta no está en main.' >&2; exit 1; }
git fetch origin main
[[ "$(git rev-parse refs/remotes/origin/main)" == "$revision" ]] || { echo 'Este cambio ya no es el último de main; se omite.'; exit 0; }
git merge-base --is-ancestor HEAD "$revision" || { echo 'La rama local no puede avanzar sin conflictos.' >&2; exit 1; }
cambios=$(git diff --name-only HEAD "$revision")
if grep -Eq '^(database/migrations/|composer\.(json|lock)$|compose[^/]*\.ya?ml$|docker/)' <<<"$cambios"; then
    echo 'Hay cambios de base de datos, dependencias PHP o Docker que requieren revisión y despliegue manual.' >&2
    exit 1
fi
[[ ! -f public/hot ]] || { echo 'Hay un servidor Vite activo o un archivo public/hot; revisa antes de desplegar.' >&2; exit 1; }
test -w public/build || { echo 'No se puede escribir en public/build.' >&2; exit 1; }

build_dir=$(mktemp -d /tmp/multiverse-build.XXXXXXXX)
cleanup() {
    git worktree remove --force "$build_dir" >/dev/null 2>&1 || true
    rmdir "$build_dir" >/dev/null 2>&1 || true
}
trap cleanup EXIT
git worktree add --detach "$build_dir" "$revision"
mkdir -p "$build_dir/vendor"
# El código y los recursos se compilan antes de modificar el checkout activo.
docker run --rm --user "$(id -u):$(id -g)" \
    -e HOME=/tmp -e npm_config_cache=/tmp/npm-cache \
    --mount "type=bind,src=$build_dir,dst=/workspace" \
    --mount "type=volume,src=smt_composer_vendor,dst=/workspace/vendor,readonly" \
    -w /workspace node:22-alpine sh -c 'npm ci --no-audit --no-fund && npm run build'
test -s "$build_dir/public/build/manifest.json"
test -d "$build_dir/public/build/assets"
# Git aborta si las modificaciones locales del servidor interfieren con el cambio.
git merge --ff-only "$revision"
mkdir -p public/build/assets
cp -a "$build_dir/public/build/assets/." public/build/assets/
cp "$build_dir/public/build/manifest.json" public/build/manifest.json.nuevo
mv -f public/build/manifest.json.nuevo public/build/manifest.json
docker compose restart app
for intento in $(seq 1 60); do
    estado=$(docker inspect -f '{{if .State.Health}}{{.State.Health.Status}}{{else}}{{.State.Status}}{{end}}' smt-app-1)
    if [[ "$estado" == healthy ]]; then
        if curl --fail --silent --show-error --max-time 20 --output /dev/null https://3.129.14.71/; then
            echo "Despliegue completado: $revision"
            exit 0
        fi
        echo 'La aplicación está activa, pero la página HTTPS no respondió correctamente.' >&2
        exit 1
    fi
    sleep 2
done
echo 'La aplicación no pasó la comprobación de salud después del reinicio.' >&2
exit 1
