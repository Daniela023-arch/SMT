# Migraciones centrales

Este directorio contiene únicamente migraciones nuevas del esquema de plataforma. La migración heredada sigue en `database/migrations`; no moverla hasta completar la clasificación y preservar el historial.

`2026_12_04_000001_create_tenant_user_directory_table` añade un localizador central de cuentas tenant (tenant, ID local, correo y estado), sin contraseña. Usa `php artisan platform:migrate-central --pretend` para inspeccionar la migración y `php artisan platform:migrate-central` para aplicarla únicamente a la conexión central. No ejecutar otros cambios centrales hasta revisar el plan y contar con respaldo.
