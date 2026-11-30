<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;

require_once __DIR__ . '/../controllers/DisponibilidadController.php';

final class DisponibilidadControllerTest extends ModeloTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->conexion->exec(
            'CREATE TABLE vendedores (
                id_vendedor INTEGER PRIMARY KEY AUTOINCREMENT,
                id_usuario INTEGER NOT NULL
            )'
        );
        $this->conexion->exec(
            'CREATE TABLE zona_venta (
                id_zona_venta INTEGER PRIMARY KEY AUTOINCREMENT,
                id_vendedor INTEGER NOT NULL,
                latitud REAL NOT NULL,
                longitud REAL NOT NULL,
                punto_referencia TEXT NOT NULL,
                estado_zona TEXT NOT NULL,
                fecha_hora TEXT NOT NULL
            )'
        );
        $this->conexion->exec('INSERT INTO vendedores (id_vendedor, id_usuario) VALUES (1, 10), (2, 20)');

        AuthController::iniciarSesion();
        $_SESSION = ['usuario_id' => 10, 'usuario_rol' => 'vendedor'];
        $_GET = ['accion' => 'disponibilidad'];
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        $_GET = [];
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        parent::tearDown();
    }

    #[Test]
    public function muestra_estado_y_ubicacion_guardados(): void
    {
        // Arrange
        $this->insertarZona(1, 'Activo', 'Entrada principal');

        // Act
        $html = $this->capturarVista(static function (): void {
            (new DisponibilidadController())->mostrar();
        });

        // Assert
        self::assertStringContainsString('Estado actual: Activo', $html);
        self::assertStringContainsString('Activo · visible en el mapa', $html);
        self::assertStringContainsString('Entrada principal', $html);
        self::assertStringContainsString('aria-checked="true"', $html);
    }

    #[Test]
    public function actualiza_a_activo_y_confirma_el_cambio(): void
    {
        // Arrange
        $this->insertarZona(1, 'Desactivo');
        $this->prepararSolicitud('Activo');

        // Act
        $html = $this->capturarVista(static function (): void {
            (new DisponibilidadController())->actualizar();
        });

        // Assert
        self::assertSame('Activo', ZonaVenta::obtenerEstadoPorVendedor(1));
        self::assertStringContainsString('Estado actualizado: ahora estás activo.', $html);
        self::assertStringContainsString('Activo · visible en el mapa', $html);
    }

    #[Test]
    public function guarda_desactivo_y_conserva_las_publicaciones_al_actualizar_a_inactivo(): void
    {
        // Arrange
        $this->insertarZona(1, 'Activo');
        $this->prepararSolicitud('Inactivo');

        // Act
        $html = $this->capturarVista(static function (): void {
            (new DisponibilidadController())->actualizar();
        });

        // Assert
        self::assertSame('Desactivo', ZonaVenta::obtenerEstadoPorVendedor(1));
        self::assertStringContainsString('Estado actualizado: ahora estás inactivo.', $html);
        self::assertStringContainsString('Inactivo · oculto en el mapa', $html);
        self::assertStringContainsString('Tus publicaciones se conservan.', $html);
    }

    #[Test]
    public function informa_si_no_hay_zona_y_no_actualiza_al_vendedor(): void
    {
        // Arrange
        $this->prepararSolicitud('Inactivo');

        // Act
        $html = $this->capturarVista(static function (): void {
            (new DisponibilidadController())->actualizar();
        });

        // Assert
        self::assertStringContainsString('Primero registra tu ubicación', $html);
        self::assertStringContainsString('Actualizar mi ubicación', $html);
        self::assertSame(0, (int) $this->conexion->query('SELECT COUNT(*) FROM zona_venta')->fetchColumn());
    }

    #[Test]
    public function conserva_el_estado_guardado_si_el_estado_es_invalido(): void
    {
        // Arrange
        $this->insertarZona(1, 'Activo');
        $this->prepararSolicitud('Disponible');

        // Act
        $html = $this->capturarVista(static function (): void {
            (new DisponibilidadController())->actualizar();
        });

        // Assert
        self::assertSame('Activo', ZonaVenta::obtenerEstadoPorVendedor(1));
        self::assertStringContainsString(
            'No fue posible actualizar tu disponibilidad. Inténtalo de nuevo.',
            $html
        );
        self::assertStringContainsString('Estado actual: Activo', $html);
    }

    #[Test]
    public function vendedor_solo_actualiza_su_zona_aunque_envie_otro_identificador(): void
    {
        // Arrange
        $this->insertarZona(1, 'Activo');
        $this->insertarZona(2, 'Activo');
        $this->prepararSolicitud('Inactivo');
        $_POST['id_vendedor'] = '2';

        // Act
        $this->capturarVista(static function (): void {
            (new DisponibilidadController())->actualizar();
        });

        // Assert
        self::assertSame('Desactivo', ZonaVenta::obtenerEstadoPorVendedor(1));
        self::assertSame('Activo', ZonaVenta::obtenerEstadoPorVendedor(2));
    }

    #[Test]
    public function muestra_mensaje_generico_y_conserva_el_estado_ante_error_de_base_de_datos(): void
    {
        // Arrange
        $this->insertarZona(1, 'Activo');
        $this->conexion->exec(
            "CREATE TRIGGER rechazar_actualizacion_estado
             BEFORE UPDATE ON zona_venta
             BEGIN
                 SELECT RAISE(FAIL, 'detalle técnico de prueba');
             END"
        );
        $this->prepararSolicitud('Inactivo');

        // Act
        $html = $this->capturarVista(static function (): void {
            (new DisponibilidadController())->actualizar();
        });

        // Assert
        self::assertSame('Activo', ZonaVenta::obtenerEstadoPorVendedor(1));
        self::assertStringContainsString(
            'No fue posible actualizar tu disponibilidad. Inténtalo de nuevo.',
            $html
        );
        self::assertStringNotContainsString('detalle técnico de prueba', $html);
    }

    private function insertarZona(int $idVendedor, string $estado, string $referencia = 'Puesto'): void
    {
        $consulta = $this->conexion->prepare(
            'INSERT INTO zona_venta (id_vendedor, latitud, longitud, punto_referencia, estado_zona, fecha_hora)
             VALUES (:id_vendedor, 17.0, -96.0, :referencia, :estado_zona, :fecha_hora)'
        );
        $consulta->execute([
            ':id_vendedor' => $idVendedor,
            ':referencia' => $referencia,
            ':estado_zona' => $estado,
            ':fecha_hora' => '2026-10-12 10:00:00',
        ]);
    }

    private function prepararSolicitud(string $estado): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['estado_zona' => $estado];
    }

    private function capturarVista(callable $accion): string
    {
        ob_start();
        $accion();

        return (string) ob_get_clean();
    }
}
