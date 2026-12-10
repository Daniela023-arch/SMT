<?php

namespace App\Livewire\Inventario;

use App\Models\Almacen;
use App\Models\CodigoIdentificacion;
use App\Models\Categoria;
use App\Models\ConfiguracionTenant;
use App\Models\ModuloTenant;
use App\Models\Existencia;
use App\Models\Producto;
use App\Models\StockMovimiento;
use App\Models\Ubicacion;
use App\Services\InventarioService;
use App\Services\ProductoService;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;

#[Title('Inventario por almacén | MULTIVERSE')]
class Show extends Component
{
    use WithPagination;
    use WithFileUploads;

    #[Locked]
    public int $establecimiento;

    #[Locked]
    public int $almacen;

    public int $productoId = 0;

    public string $cantidad = '';

    public string $motivo = '';

    public string $ubicacionNombre = 'Principal';

    public string $buscar = '';

    public string $codigoEscaneado = '';

    public string $tipoCodigo = 'barcode';

    public string $pestana = 'existencias';
    public string $filtroCategoria = '';
    public string $filtroUbicacion = '';
    public string $filtroEstado = '';
    public bool $modalCategorias = false;
    public string $nombreCategoria = '';
    public ?int $categoriaEditandoId = null;
    public bool $modalProducto = false;
    public bool $modalMovimiento = false;
    public bool $modalDetalle = false;
    public bool $modalSuspender = false;
    public bool $modalCargaMasiva = false;
    public bool $editandoProducto = false;
    public $archivoCargaMasiva = null;
    public ?array $resultadoCargaMasiva = null;
    public string $tipoMovimiento = 'entrada';
    public int $productoSeleccionado = 0;
    public ?int $productoEscaneadoId = null;
    public string $nombre = '';
    public string $descripcion = '';
    public string $sku = '';
    public string $codigoBarras = '';
    public string $categoriaId = '';
    public string $unidadMedida = 'pieza';
    public string $especificacionMedida = '';
    public string $unidadEmpaque = '';
    public string $cantidadPorEmpaque = '';
    public string $fabricante = '';
    public string $modelo = '';
    public string $stockInicial = '0';
    public string $stockMinimo = '0';
    public string $costoUnitario = '0';
    public string $precioVenta = '0';
    public $imagen = null;
    public ?string $imagenActual = null;

    protected function messages(): array
    {
        return [
            'cantidad.regex' => 'La cantidad debe ser un número entero.',
            'stockInicial.regex' => 'El stock inicial debe ser un número entero.',
            'stockMinimo.regex' => 'El stock mínimo debe ser un número entero.',
            'cantidadPorEmpaque.regex' => 'El contenido del empaque debe ser un número entero.',
        ];
    }
    public function mount(int $establecimiento, int $almacen): void
    {
        $this->establecimiento = $establecimiento;
        $this->almacen = $almacen;
    }

    public function updatingBuscar(): void { $this->resetPage(); }
    public function updatingFiltroCategoria(): void { $this->resetPage(); }
    public function updatingFiltroUbicacion(): void { $this->resetPage(); }
    public function updatingFiltroEstado(): void { $this->resetPage(); }

    private function usaUbicaciones(): bool
    {
        $tenantId = auth()->user()->tenant_id;
        $seleccion = ModuloTenant::query()->where('tenant_id', $tenantId)
            ->whereHas('modulo', fn ($query) => $query->where('clave', 'inventario_ubicaciones'))
            ->value('habilitado');
        if ($seleccion !== null) {
            return (bool) $seleccion;
        }

        $config = ConfiguracionTenant::query()->where('tenant_id', $tenantId)->first();
        return (bool) data_get($config?->preferencias, 'inventario.usar_ubicaciones', true);
    }

    public function registrarEntrada(InventarioService $service): void
    {
        $this->autorizarOperador();
        $this->ubicacionNombre = $this->usaUbicaciones() ? trim($this->ubicacionNombre) : 'Principal';
        $datos = $this->validate([
            'productoId' => ['required', 'integer', 'min:1'],
            'cantidad' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(?:\.0+)?$/'],
            'motivo' => ['nullable', 'string', 'max:1000'],
            'ubicacionNombre' => ['required', 'string', 'max:255'],
        ]);

        $tenantId = (int) auth()->user()->tenant_id;
        $ubicacionNombre = trim($datos['ubicacionNombre']);

        DB::transaction(function () use ($service, $tenantId, $datos, $ubicacionNombre): void {
            $ubicacion = Ubicacion::query()
                ->where('tenant_id', $tenantId)
                ->where('almacen_id', $this->almacen)
                ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($ubicacionNombre)])
                ->first();

            if ($ubicacion === null) {
                $ubicacion = Ubicacion::query()->create([
                    'tenant_id' => $tenantId,
                    'almacen_id' => $this->almacen,
                    'nombre' => $ubicacionNombre,
                ]);
            }

            $service->registrarEntradaEnAlmacen(
                $tenantId,
                $datos['productoId'],
                $this->almacen,
                (float) $datos['cantidad'],
                ubicacionId: (int) $ubicacion->getKey(),
                usuarioId: (int) auth()->id(),
                motivo: $datos['motivo'] ?: 'Entrada registrada desde almacén',
                tipo: 'entrada_manual',
            );
        });

        $this->reset('cantidad', 'motivo');
        $this->ubicacionNombre = 'Principal';
        Flux::toast(variant: 'success', text: 'Entrada registrada.');
    }

    public function abrirCategorias(): void
    {
        $this->autorizarAltaProducto();
        $this->reset('nombreCategoria', 'categoriaEditandoId');
        $this->resetValidation('nombreCategoria');
        $this->modalCategorias = true;
    }

    public function editarCategoria(int $id): void
    {
        $this->autorizarAltaProducto();
        $categoria = Categoria::query()->where('tenant_id', auth()->user()->tenant_id)->findOrFail($id);
        $this->categoriaEditandoId = $categoria->id;
        $this->nombreCategoria = $categoria->nombre;
        $this->resetValidation('nombreCategoria');
    }

    public function guardarCategoria(): void
    {
        $this->autorizarAltaProducto();
        $this->nombreCategoria = trim($this->nombreCategoria);
        $this->validate(['nombreCategoria' => ['required', 'string', 'max:255']]);
        $tenantId = (int) auth()->user()->tenant_id;
        $duplicada = Categoria::query()->where('tenant_id', $tenantId)
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($this->nombreCategoria)])
            ->when($this->categoriaEditandoId, fn ($query) => $query->whereKeyNot($this->categoriaEditandoId))->exists();
        if ($duplicada) {
            $this->addError('nombreCategoria', 'Ya existe una categoría con ese nombre.');
            return;
        }
        if ($this->categoriaEditandoId) {
            Categoria::query()->where('tenant_id', $tenantId)->findOrFail($this->categoriaEditandoId)->update(['nombre' => $this->nombreCategoria]);
        } else {
            $categoria = Categoria::query()->create(['tenant_id' => $tenantId, 'nombre' => $this->nombreCategoria]);
            $this->categoriaId = (string) $categoria->id;
            $this->modalCategorias = false;
        }
        $this->reset('nombreCategoria', 'categoriaEditandoId');
        Flux::toast(variant: 'success', text: 'Categoría guardada.');
    }

    public function abrirNuevoProducto(): void
    {
        $this->autorizarAltaProducto();
        $this->resetFormularioProducto();
        $this->modalProducto = true;
    }

    public function abrirEdicion(int $productoId): void
    {
        $this->autorizarEdicionProducto();
        $producto = $this->productoDelAlmacen($productoId, true);
        $this->productoSeleccionado = (int) $producto->id;
        $this->nombre = $producto->nombre;
        $this->descripcion = (string) ($producto->descripcion ?? '');
        $this->sku = $producto->sku;
        $this->codigoBarras = (string) $producto->codigosIdentificacion()->where('tipo', 'barcode')->value('codigo');
        $this->categoriaId = (string) ($producto->categoria_id ?? '');
        $this->unidadMedida = $producto->unidad_medida;
        $this->especificacionMedida = (string) $producto->especificacion_medida;
        $this->unidadEmpaque = (string) $producto->unidad_empaque;
        $this->cantidadPorEmpaque = (string) ($producto->cantidad_por_empaque ?? '');
        $this->fabricante = (string) $producto->fabricante;
        $this->modelo = (string) $producto->modelo;
        $this->imagenActual = $producto->imagen_path;
        $this->stockMinimo = (string) $producto->stock_minimo;
        $this->costoUnitario = (string) $producto->costo_unitario;
        $this->precioVenta = (string) $producto->precio_venta;
        $this->editandoProducto = true;
        $this->modalProducto = true;
    }

    public function guardarProducto(ProductoService $productos, InventarioService $inventario): void
    {
        if (! $this->usaUbicaciones()) $this->ubicacionNombre = 'Principal';
        $this->editandoProducto ? $this->autorizarEdicionProducto() : $this->autorizarAltaProducto();
        $tenantId = (int) auth()->user()->tenant_id;
        if ($this->editandoProducto) {
            $this->productoDelAlmacen($this->productoSeleccionado, true);
        }
        $datos = $this->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'sku' => ['required', 'string', 'max:100'],
            'codigoBarras' => ['nullable', 'string', 'max:255'],
            'categoriaId' => ['required', 'integer', 'exists:categorias,id'],
            'unidadMedida' => ['required', 'string', 'max:30'],
            'especificacionMedida' => ['nullable', 'string', 'max:120'],
            'unidadEmpaque' => ['nullable', 'string', 'max:60'],
            'cantidadPorEmpaque' => ['nullable', 'numeric', 'gt:0', 'regex:/^\d+(?:\.0+)?$/'],
            'fabricante' => ['nullable', 'string', 'max:255'],
            'modelo' => ['nullable', 'string', 'max:255'],
            'stockInicial' => $this->editandoProducto ? ['exclude'] : ['required', 'numeric', 'min:0', 'regex:/^\d+(?:\.0+)?$/'],
            'stockMinimo' => ['required', 'numeric', 'min:0', 'regex:/^\d+(?:\.0+)?$/'],
            'costoUnitario' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'precioVenta' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'ubicacionNombre' => [$this->editandoProducto ? 'nullable' : 'required', 'string', 'max:255'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);
        Categoria::query()->where('tenant_id', $tenantId)->findOrFail($datos['categoriaId']);

        $eraEdicion = $this->editandoProducto;
        $imagenAnterior = null;
        DB::transaction(function () use ($datos, $productos, $inventario, $tenantId, &$imagenAnterior): void {
            $atributos = [
                'nombre' => trim($datos['nombre']),
                'descripcion' => trim($datos['descripcion'] ?? '') ?: null,
                'sku' => trim($datos['sku']),
                'categoria_id' => (int) $datos['categoriaId'],
                'unidad_medida' => trim($datos['unidadMedida']),
                'especificacion_medida' => trim($datos['especificacionMedida'] ?? '') ?: null,
                'unidad_empaque' => trim($datos['unidadEmpaque'] ?? '') ?: null,
                'cantidad_por_empaque' => filled($datos['cantidadPorEmpaque'] ?? null) ? $datos['cantidadPorEmpaque'] : null,
                'fabricante' => trim($datos['fabricante'] ?? '') ?: null,
                'modelo' => trim($datos['modelo'] ?? '') ?: null,
                'stock_minimo' => $datos['stockMinimo'],
                'costo_unitario' => $datos['costoUnitario'],
                'precio_venta' => $datos['precioVenta'],
            ];

            if ($this->editandoProducto) {
                $producto = $productos->actualizar($tenantId, $this->productoSeleccionado, $atributos);
            } else {
                $producto = $productos->crear($tenantId, $atributos);
                if ((float) $datos['stockInicial'] > 0) {
                    $ubicacion = $this->obtenerOCrearUbicacion($tenantId, $datos['ubicacionNombre']);
                    $inventario->registrarEntradaEnAlmacen($tenantId, (int) $producto->id, $this->almacen, (float) $datos['stockInicial'], (int) $ubicacion->id, usuarioId: (int) auth()->id(), motivo: 'Stock inicial al crear producto', tipo: 'entrada_inicial');
                } else {
                    $ubicacion = $this->obtenerOCrearUbicacion($tenantId, $datos['ubicacionNombre']);
                    Existencia::query()->firstOrCreate([
                        'tenant_id' => $tenantId,
                        'almacen_id' => $this->almacen,
                        'producto_id' => $producto->id,
                        'ubicacion_id' => $ubicacion->id,
                        'lote_id' => null,
                    ], ['cantidad' => 0]);
                }
                DB::table('producto_almacen')->updateOrInsert(
                    ['tenant_id' => $tenantId, 'almacen_id' => $this->almacen, 'producto_id' => $producto->id],
                    ['activo' => true, 'updated_at' => now(), 'created_at' => now()],
                );
            }

            $codigo = trim($datos['codigoBarras'] ?? '');
            if ($codigo !== '') {
                $existente = CodigoIdentificacion::query()->where('tenant_id', $tenantId)->where('codigo', $codigo)->first();
                if ($existente && (int) $existente->producto_id !== (int) $producto->id) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['codigoBarras' => 'Este código ya está vinculado a otro producto.']);
                }
                $codigoActual = CodigoIdentificacion::query()->where('tenant_id', $tenantId)->where('producto_id', $producto->id)->where('tipo', 'barcode')->first();
                if ($codigoActual && ! $existente) {
                    $codigoActual->update(['codigo' => $codigo]);
                } elseif (! $existente) {
                    CodigoIdentificacion::query()->create(['tenant_id' => $tenantId, 'producto_id' => $producto->id, 'tipo' => 'barcode', 'codigo' => $codigo]);
                }
            }

            if ($this->imagen !== null) {
                $imagenAnterior = $producto->imagen_path;
                $producto->update(['imagen_path' => $this->imagen->store('productos/'.$tenantId, 'public')]);
            }
        });

        if ($imagenAnterior) {
            Storage::disk('public')->delete($imagenAnterior);
        }
        $this->modalProducto = false;
        $this->resetFormularioProducto();
        Flux::toast(variant: 'success', text: $eraEdicion ? 'Producto actualizado.' : 'Producto creado en este almacén.');
    }

    public function abrirMovimiento(int $productoId, string $tipo): void
    {
        $this->autorizarOperador();
        abort_unless(in_array($tipo, ['entrada', 'baja'], true), 404);
        $this->productoSeleccionado = $productoId;
        $this->tipoMovimiento = $tipo;
        $this->cantidad = '';
        $this->motivo = '';
        $this->ubicacionNombre = 'Principal';
        $this->modalMovimiento = true;
    }

    public function verProducto(int $productoId): void
    {
        $this->autorizarOperador();
        $this->productoDelAlmacen($productoId, true);
        $this->productoSeleccionado = $productoId;
        $this->modalDetalle = true;
    }

    public function confirmarBaja(int $productoId): void
    {
        $this->autorizarOperador();
        $this->productoDelAlmacen($productoId, true);
        $this->productoSeleccionado = $productoId;
        $this->tipoMovimiento = 'baja';
        $this->cantidad = '';
        $this->motivo = '';
        $this->modalMovimiento = true;
    }

    public function abrirSuspension(int $productoId): void
    {
        $this->autorizarGestorCatalogo();
        $this->productoDelAlmacen($productoId, true);
        $this->productoSeleccionado = $productoId;
        $this->modalSuspender = true;
    }

    public function suspenderProducto(): void
    {
        $this->autorizarGestorCatalogo();
        $this->productoDelAlmacen($this->productoSeleccionado, true);
        DB::table('producto_almacen')->where('tenant_id', auth()->user()->tenant_id)
            ->where('almacen_id', $this->almacen)->where('producto_id', $this->productoSeleccionado)
            ->update(['activo' => false, 'updated_at' => now()]);
        $this->modalSuspender = false;
        Flux::toast(variant: 'success', text: 'Producto suspendido en este almacén. Su stock e historial se conservaron.');
    }

    public function reactivarProducto(int $productoId): void
    {
        $this->autorizarGestorCatalogo();
        $affected = DB::table('producto_almacen')->where('tenant_id', auth()->user()->tenant_id)
            ->where('almacen_id', $this->almacen)->where('producto_id', $productoId)->update(['activo' => true, 'updated_at' => now()]);
        abort_unless($affected > 0, 404);
        Flux::toast(variant: 'success', text: 'Producto reactivado en este almacén.');
    }

    public function guardarMovimiento(InventarioService $service): void
    {
        if (! $this->usaUbicaciones()) $this->ubicacionNombre = 'Principal';
        $this->autorizarOperador();
        $datos = $this->validate([
            'productoSeleccionado' => ['required', 'integer', 'min:1'],
            'cantidad' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(?:\.0+)?$/'],
            'motivo' => [$this->tipoMovimiento === 'baja' ? 'required' : 'nullable', 'string', 'max:1000'],
            'ubicacionNombre' => ['required', 'string', 'max:255'],
        ]);
        $tenantId = (int) auth()->user()->tenant_id;
        $this->productoDelAlmacen((int) $datos['productoSeleccionado'], true);

        if ($this->tipoMovimiento === 'entrada') {
            DB::transaction(function () use ($service, $tenantId, $datos): void {
                $ubicacion = $this->obtenerOCrearUbicacion($tenantId, $datos['ubicacionNombre']);
                $service->registrarEntradaEnAlmacen($tenantId, $datos['productoSeleccionado'], $this->almacen, (float) $datos['cantidad'], (int) $ubicacion->id, usuarioId: (int) auth()->id(), motivo: $datos['motivo'] ?: 'Entrada manual', tipo: 'entrada_manual');
            });
        } else {
            $service->registrarSalidaDeAlmacen($tenantId, $datos['productoSeleccionado'], $this->almacen, (float) $datos['cantidad'], usuarioId: (int) auth()->id(), motivo: $datos['motivo'], tipo: 'baja_manual');
        }

        $this->modalMovimiento = false;
        $this->reset('cantidad', 'motivo');
        Flux::toast(variant: 'success', text: $this->tipoMovimiento === 'entrada' ? 'Existencias agregadas.' : 'Producto dado de baja del almacén.');
    }

    private function obtenerOCrearUbicacion(int $tenantId, string $nombre): Ubicacion
    {
        $nombre = $this->usaUbicaciones() ? trim($nombre) : 'Principal';
        $ubicacion = Ubicacion::query()->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])->first();
        return $ubicacion ?? Ubicacion::query()->create(['tenant_id' => $tenantId, 'almacen_id' => $this->almacen, 'nombre' => $nombre]);
    }

    private function productoDelAlmacen(int $productoId, bool $soloActivo = false): Producto
    {
        return Producto::query()->where('tenant_id', auth()->user()->tenant_id)
            ->when($soloActivo, fn ($query) => $query->where('activo', true))
            ->whereHas('existencias', fn ($query) => $query->where('tenant_id', auth()->user()->tenant_id)->where('almacen_id', $this->almacen))
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('producto_almacen as pa')->whereColumn('pa.producto_id', 'productos.id')->where('pa.tenant_id', auth()->user()->tenant_id)->where('pa.almacen_id', $this->almacen)->where('pa.activo', true))
            ->findOrFail($productoId);
    }

    private function resetFormularioProducto(): void
    {
        $this->reset('productoSeleccionado', 'nombre', 'descripcion', 'sku', 'codigoBarras', 'categoriaId', 'fabricante', 'modelo', 'especificacionMedida', 'unidadEmpaque', 'cantidadPorEmpaque');
        $this->reset('imagen');
        $this->imagenActual = null;
        $this->productoEscaneadoId = null;
        $this->unidadMedida = 'pieza';
        $this->stockInicial = '0';
        $this->stockMinimo = '0';
        $this->costoUnitario = '0';
        $this->precioVenta = '0';
        $this->ubicacionNombre = 'Principal';
        $this->editandoProducto = false;
        $this->resetValidation();
    }

    public function abrirCargaMasiva(): void
    {
        $this->autorizarAltaProducto();
        $this->reset('archivoCargaMasiva', 'resultadoCargaMasiva');
        $this->resetValidation();
        $this->modalCargaMasiva = true;
    }

    public function descargarPlantillaCargaMasiva()
    {
        $this->autorizarAltaProducto();

        return response()->streamDownload(function (): void {
            echo "sku;nombre;categoria;unidad_medida;stock_inicial;stock_minimo;costo_unitario;precio_venta;ubicacion;codigo_barras\n";
            echo "TOR-001;Tornillo 1/4;;pieza;100;10;2.50;4.00;A-01;750000000001\n";
        }, 'plantilla-inventario.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importarCargaMasiva(ProductoService $productos, InventarioService $inventario): void
    {
        $this->autorizarAltaProducto();
        $this->validate([
            'archivoCargaMasiva' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ], [
            'archivoCargaMasiva.required' => 'Selecciona un archivo CSV para importar.',
            'archivoCargaMasiva.mimes' => 'El archivo debe estar en formato CSV o TXT.',
            'archivoCargaMasiva.max' => 'El archivo no puede superar 10 MB.',
        ]);

        $stream = fopen($this->archivoCargaMasiva->getRealPath(), 'rb');
        if (! is_resource($stream)) {
            $this->addError('archivoCargaMasiva', 'No se pudo leer el archivo. Intenta guardarlo nuevamente como CSV.');
            return;
        }

        $firstLine = fgets($stream);
        $delimiter = is_string($firstLine) && substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($stream);
        $headers = fgetcsv($stream, null, $delimiter, '"', '\\');
        if (! is_array($headers)) {
            fclose($stream);
            $this->addError('archivoCargaMasiva', 'El CSV está vacío.');
            return;
        }
        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]) ?? $headers[0];
        $headers = array_map(fn ($header) => mb_strtolower(trim((string) $header)), $headers);
        if (array_diff(['sku', 'nombre'], $headers) !== []) {
            fclose($stream);
            $this->addError('archivoCargaMasiva', 'El archivo debe incluir las columnas sku y nombre. Descarga la plantilla para ver el formato.');
            return;
        }

        $tenantId = (int) auth()->user()->tenant_id;
        $usuarioId = (int) auth()->id();
        $creados = 0;
        $omitidos = 0;
        $errores = [];
        $filas = 0;

        while (($values = fgetcsv($stream, null, $delimiter, '"', '\\')) !== false) {
            if ($values === [null] || $values === []) {
                continue;
            }
            $filas++;
            $numeroFila = $filas + 1;
            if ($filas > 5000) {
                $errores[] = ['fila' => $numeroFila, 'mensaje' => 'Se detuvo la importación: el límite es 5,000 filas.'];
                break;
            }

            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = trim((string) ($values[$index] ?? ''));
            }

            $sku = $row['sku'] ?? '';
            $nombre = $row['nombre'] ?? '';
            $cantidad = $row['stock_inicial'] ?? '0';
            $stockMinimo = $row['stock_minimo'] ?? '0';
            $costo = $row['costo_unitario'] ?? '0';
            $precio = $row['precio_venta'] ?? '0';
            $decimalValido = fn (string $value, int $precision = 4): bool => preg_match('/^\d+(?:\.\d{1,'.$precision.'})?$/D', $value) === 1;

            if ($sku === '' || mb_strlen($sku) > 255 || $nombre === '' || mb_strlen($nombre) > 255) {
                $errores[] = ['fila' => $numeroFila, 'mensaje' => 'SKU y nombre son obligatorios y deben tener máximo 255 caracteres.'];
                $omitidos++;
                continue;
            }
            if (! preg_match('/^\d+(?:\.0+)?$/D', $cantidad) || ! preg_match('/^\d+(?:\.0+)?$/D', $stockMinimo) || ! $decimalValido($costo, 2) || ! $decimalValido($precio, 2)) {
                $errores[] = ['fila' => $numeroFila, 'sku' => $sku, 'mensaje' => 'Stock y stock mínimo deben ser números enteros no negativos. Para los precios, usa punto decimal.'];
                $omitidos++;
                continue;
            }

            try {
                DB::transaction(function () use ($row, $sku, $nombre, $cantidad, $stockMinimo, $costo, $precio, $tenantId, $usuarioId, $productos, $inventario): void {
                    $productoExistente = Producto::withTrashed()->where('tenant_id', $tenantId)->where('sku', $sku)->first();
                    if ($productoExistente?->trashed()) {
                        throw new \RuntimeException('El SKU corresponde a un producto suspendido o eliminado del catálogo.');
                    }

                    if ($productoExistente && DB::table('producto_almacen')->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)->where('producto_id', $productoExistente->id)->exists()) {
                        throw new \RuntimeException('El producto ya está asignado a este almacén; no se modificó su existencia.');
                    }

                    $producto = $productoExistente;
                    if ($producto === null) {
                        $categoria = null;
                        if (filled($row['categoria'] ?? null)) {
                            $categoria = Categoria::query()->where('tenant_id', $tenantId)
                                ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($row['categoria'])])->first();
                            if ($categoria === null) {
                                throw new \RuntimeException('La categoría indicada no existe en este tenant.');
                            }
                        }

                        $producto = $productos->crear($tenantId, [
                            'sku' => $sku,
                            'nombre' => $nombre,
                            'categoria_id' => $categoria?->getKey(),
                            'unidad_medida' => ($row['unidad_medida'] ?? '') ?: 'pieza',
                            'stock_minimo' => $stockMinimo,
                            'costo_unitario' => $costo,
                            'precio_venta' => $precio,
                            'activo' => true,
                        ]);
                    }

                    $ubicacion = $this->obtenerOCrearUbicacion($tenantId, ($row['ubicacion'] ?? '') ?: 'Principal');
                    DB::table('producto_almacen')->updateOrInsert(
                        ['tenant_id' => $tenantId, 'almacen_id' => $this->almacen, 'producto_id' => $producto->id],
                        ['activo' => true, 'updated_at' => now(), 'created_at' => now()],
                    );

                    if (filled($row['codigo_barras'] ?? null)) {
                        $barcode = trim($row['codigo_barras']);
                        $barcodeProducto = CodigoIdentificacion::query()->where('tenant_id', $tenantId)->where('codigo', $barcode)->first();
                        if ($barcodeProducto && (int) $barcodeProducto->producto_id !== (int) $producto->id) {
                            throw new \RuntimeException('El código de barras ya pertenece a otro producto.');
                        }
                        if (! $barcodeProducto) {
                            CodigoIdentificacion::query()->create(['tenant_id' => $tenantId, 'producto_id' => $producto->id, 'tipo' => 'barcode', 'codigo' => $barcode]);
                        }
                    }

                    if ((float) $cantidad > 0) {
                        $inventario->registrarEntradaEnAlmacen($tenantId, (int) $producto->id, $this->almacen, (float) $cantidad, (int) $ubicacion->id, usuarioId: $usuarioId, motivo: 'Carga masiva de inventario', tipo: 'entrada_inicial');
                    } else {
                        Existencia::query()->firstOrCreate([
                            'tenant_id' => $tenantId,
                            'almacen_id' => $this->almacen,
                            'producto_id' => $producto->id,
                            'ubicacion_id' => $ubicacion->id,
                            'lote_id' => null,
                        ], ['cantidad' => 0]);
                    }
                });
                $creados++;
            } catch (\Throwable $exception) {
                report($exception);
                $omitidos++;
                $message = $exception instanceof \RuntimeException ? $exception->getMessage() : 'No se pudo importar la fila. Revisa SKU, categoría y código de barras.';
                $errores[] = ['fila' => $numeroFila, 'sku' => $sku, 'mensaje' => $message];
            }
        }
        fclose($stream);

        $this->resultadoCargaMasiva = ['filas' => min($filas, 5000), 'importados' => $creados, 'omitidos' => $omitidos, 'errores' => array_slice($errores, 0, 20)];
        $this->reset('archivoCargaMasiva');
        $this->resetPage();
        Flux::toast(variant: $omitidos === 0 ? 'success' : 'warning', text: $creados.' productos agregados; '.$omitidos.' filas omitidas.');
    }

    public function registrarSalida(InventarioService $service): void
    {
        $this->autorizarOperador();
        $datos = $this->validate([
            'productoId' => ['required', 'integer', 'min:1'],
            'cantidad' => ['required', 'numeric', 'gt:0', 'regex:/^\d+(?:\.0+)?$/'],
            'motivo' => ['required', 'string', 'max:1000'],
        ]);

        $service->registrarSalidaDeAlmacen(
            (int) auth()->user()->tenant_id,
            $datos['productoId'],
            $this->almacen,
            (float) $datos['cantidad'],
            usuarioId: (int) auth()->id(),
            motivo: $datos['motivo'],
            tipo: 'salida_manual',
        );

        $this->reset('cantidad', 'motivo');
        Flux::toast(variant: 'success', text: 'Salida registrada.');
    }

    public function updatedCodigoEscaneado(string $value): void
    {
        $this->autorizarOperador();
        $this->productoEscaneadoId = null;
        $this->productoId = 0;
        $this->resetErrorBag('codigoEscaneado');
        $codigo = trim($value);
        if ($codigo !== '') {
            $this->seleccionarProductoPorCodigo($codigo);
        }
    }

    public function buscarCodigo(): void
    {
        $this->autorizarOperador();
        $this->productoEscaneadoId = null;
        $this->productoId = 0;
        $this->resetErrorBag('codigoEscaneado');
        $codigo = trim($this->codigoEscaneado);
        if ($codigo === '') {
            $this->addError('codigoEscaneado', 'Escanea o escribe un código para consultar el producto.');
            return;
        }

        if (! $this->seleccionarProductoPorCodigo($codigo)) {
            $this->addError('codigoEscaneado', 'No encontramos ese código en este almacén.');
        }
    }

    private function seleccionarProductoPorCodigo(string $codigo): bool
    {
        $tenantId = (int) auth()->user()->tenant_id;
        $producto = Producto::query()->where('tenant_id', $tenantId)->where('activo', true)
            ->where(fn ($query) => $query->where('sku', $codigo)
                ->orWhereHas('codigosIdentificacion', fn ($codes) => $codes->where('tenant_id', $tenantId)->where('codigo', $codigo)))
            ->first();

        if ($producto === null) return false;

        $asignado = DB::table('producto_almacen')->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)->where('producto_id', $producto->id)->where('activo', true)->exists();
        if (! $asignado) return false;

        $this->productoId = (int) $producto->getKey();
        $this->productoEscaneadoId = (int) $producto->getKey();
        return true;
    }

    public function guardarCodigo(): void
    {
        $this->autorizarOperador();
        $tenantId = (int) auth()->user()->tenant_id;
        $datos = $this->validate([
            'productoId' => ['required', 'integer', 'min:1'],
            'codigoEscaneado' => ['required', 'string', 'max:255'],
            'tipoCodigo' => ['required', 'in:barcode,qr'],
        ]);
        $producto = Producto::query()->where('tenant_id', $tenantId)->where('activo', true)->findOrFail($datos['productoId']);
        $codigo = trim($datos['codigoEscaneado']);

        if (CodigoIdentificacion::query()->where('tenant_id', $tenantId)->where('codigo', $codigo)->exists()) {
            $this->addError('codigoEscaneado', 'Ese código ya está asignado a un producto.');
            return;
        }

        CodigoIdentificacion::query()->create([
            'tenant_id' => $tenantId,
            'producto_id' => $producto->getKey(),
            'tipo' => $datos['tipoCodigo'],
            'codigo' => $codigo,
        ]);

        $this->reset('codigoEscaneado');
        Flux::toast(variant: 'success', text: 'Código asociado al producto. Ya puedes usarlo para escanear entradas.');
    }

    private function autorizarOperador(): void
    {
        $user = auth()->user();
        $tenantId = (int) $user->tenant_id;
        $hasRole = $user->roles()
            ->whereIn('roles.slug', ['admin', 'gerente', 'almacen'])
            ->wherePivot('tenant_id', $tenantId)
            ->exists();
        $warehouse = Almacen::query()->where('tenant_id', $tenantId)->where('establecimiento_id', $this->establecimiento)
            ->where('activo', true)->whereHas('establecimiento', fn ($query) => $query->where('activo', true))->find($this->almacen);
        $admin = $user->roles()->where('roles.slug', 'admin')->wherePivot('tenant_id', $tenantId)->exists();
        $manager = $user->roles()->where('roles.slug', 'gerente')->wherePivot('tenant_id', $tenantId)->exists();
        $isWarehouseOperator = ! $admin && ! $manager
            && $user->roles()->where('roles.slug', 'almacen')->wherePivot('tenant_id', $tenantId)->exists();
        $assigned = DB::table('usuario_establecimiento')->where('tenant_id', $tenantId)->where('usuario_id', $user->getKey())
            ->where('establecimiento_id', $this->establecimiento)->exists();
        $warehouseAssigned = DB::table('usuario_almacen')->where('tenant_id', $tenantId)
            ->where('usuario_id', $user->getKey())->where('almacen_id', $this->almacen)->exists();

        abort_unless(
            $hasRole
                && $warehouse !== null
                && ($admin || $user->puede_ver_almacen)
                && ($admin || ($manager ? $assigned : ($isWarehouseOperator ? $warehouseAssigned : $assigned))),
            403,
        );
    }

    private function autorizarGestorCatalogo(): void
    {
        $this->autorizarOperador();
        $user = auth()->user();
        abort_unless($user->roles()->whereIn('roles.slug', ['admin', 'gerente'])->wherePivot('tenant_id', $user->tenant_id)->exists(), 403);
    }

    private function autorizarEdicionProducto(): void
    {
        $this->autorizarOperador();
        $user = auth()->user();
        abort_unless($user->roles()->whereIn('roles.slug', ['admin', 'gerente', 'almacen'])->wherePivot('tenant_id', $user->tenant_id)->exists(), 403);
    }

    private function autorizarAltaProducto(): void
    {
        $this->autorizarOperador();
        $user = auth()->user();
        abort_unless($user->roles()->whereIn('roles.slug', ['admin', 'gerente', 'almacen'])->wherePivot('tenant_id', $user->tenant_id)->exists(), 403);
    }

    public function render()
    {
        $this->autorizarOperador();
        $tenantId = (int) auth()->user()->tenant_id;
        $productosInventario = Producto::query()
            ->where('tenant_id', $tenantId)->where('activo', true)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('producto_almacen as pa')->whereColumn('pa.producto_id', 'productos.id')->where('pa.tenant_id', $tenantId)->where('pa.almacen_id', $this->almacen)->where('pa.activo', true))
            ->whereHas('existencias', fn ($stocks) => $stocks->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen))
            ->when($this->buscar !== '', fn ($query) => $query->where(fn ($q) => $q->where('nombre', 'ilike', '%'.$this->buscar.'%')->orWhere('sku', 'ilike', '%'.$this->buscar.'%')->orWhereHas('codigosIdentificacion', fn ($codes) => $codes->where('tenant_id', $tenantId)->where('codigo', 'ilike', '%'.$this->buscar.'%'))))
            ->when($this->filtroCategoria !== '', fn ($query) => $query->where('categoria_id', $this->filtroCategoria))
            ->when($this->usaUbicaciones() && $this->filtroUbicacion !== '', fn ($query) => $query->whereHas('existencias', fn ($stocks) => $stocks->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)->where('ubicacion_id', $this->filtroUbicacion)))
            ->when($this->filtroEstado === 'bajo', fn ($query) => $query->whereRaw('(select coalesce(sum(e2.cantidad), 0) from existencias e2 where e2.tenant_id = productos.tenant_id and e2.almacen_id = ? and e2.producto_id = productos.id) <= productos.stock_minimo', [$this->almacen]))
            ->when($this->filtroEstado === 'disponible', fn ($query) => $query->whereRaw('(select coalesce(sum(e2.cantidad), 0) from existencias e2 where e2.tenant_id = productos.tenant_id and e2.almacen_id = ? and e2.producto_id = productos.id) > productos.stock_minimo', [$this->almacen]))
            ->withSum(['existencias as stock_almacen' => fn ($stocks) => $stocks->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)], 'cantidad')
            ->with('categoria:id,nombre')
            ->with('codigosIdentificacion:id,producto_id,tipo,codigo')
            ->with(['existencias' => fn ($stocks) => $stocks->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)->with('ubicacion:id,nombre')])
            ->orderBy('nombre')->paginate(10);
        $productosSuspendidos = Producto::query()->where('tenant_id', $tenantId)->where('activo', true)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('producto_almacen as pa')->whereColumn('pa.producto_id', 'productos.id')->where('pa.tenant_id', $tenantId)->where('pa.almacen_id', $this->almacen)->where('pa.activo', false))
            ->withSum(['existencias as stock_almacen' => fn ($stocks) => $stocks->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)], 'cantidad')
            ->with(['categoria:id,nombre', 'existencias' => fn ($stocks) => $stocks->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)->with('ubicacion:id,nombre')])
            ->orderBy('nombre')->get();
        $movimientos = StockMovimiento::query()
            ->where('tenant_id', $tenantId)
            ->where(fn ($query) => $query->where('almacen_origen_id', $this->almacen)->orWhere('almacen_destino_id', $this->almacen))
            ->with('producto:id,sku,nombre')
            ->latest('id')
            ->limit(20)
            ->get();
        $bajas = StockMovimiento::query()->where('tenant_id', $tenantId)->where('almacen_origen_id', $this->almacen)
            ->whereIn('tipo', ['baja_manual', 'salida_manual'])->with('producto:id,sku,nombre')->latest('id')->limit(50)->get();
        $productos = Producto::query()->where('tenant_id', $tenantId)->where('activo', true)->orderBy('nombre')->get(['id', 'sku', 'nombre']);
        $categorias = Categoria::query()->where('tenant_id', $tenantId)->orderBy('nombre')->get(['id', 'nombre']);
        $opcionesInventario = collect(['productos', 'categorias', 'existencias', 'estado'])->mapWithKeys(function ($opcion) use ($tenantId) {
            $valor = ModuloTenant::query()->where('tenant_id', $tenantId)
                ->whereHas('modulo', fn ($query) => $query->where('clave', 'inventario_'.$opcion))
                ->value('habilitado');
            return [$opcion => $valor === null ? true : (bool) $valor];
        });
        $usarUbicaciones = $this->usaUbicaciones();
        $ubicaciones = Ubicacion::query()->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)->orderBy('nombre')->get(['id', 'nombre']);
        $productoEscaneado = $this->productoEscaneadoId ? Producto::query()->where('tenant_id', $tenantId)->whereKey($this->productoEscaneadoId)->with('categoria:id,nombre')->withSum(['existencias as stock_almacen' => fn ($stocks) => $stocks->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)], 'cantidad')->with(['existencias' => fn ($stocks) => $stocks->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)->with('ubicacion:id,nombre')])->first() : null;
        $productoDetalle = $this->productoSeleccionado ? Producto::query()->where('tenant_id', $tenantId)->whereKey($this->productoSeleccionado)->with('categoria:id,nombre')->withSum(['existencias as stock_almacen' => fn ($stocks) => $stocks->where('tenant_id', $tenantId)->where('almacen_id', $this->almacen)], 'cantidad')->first() : null;

        return view('livewire.inventario.show', compact('productosInventario', 'productosSuspendidos', 'movimientos', 'bajas', 'productos', 'categorias', 'ubicaciones', 'usarUbicaciones', 'opcionesInventario', 'productoEscaneado', 'productoDetalle'))->layout('layouts.app');
    }
}
