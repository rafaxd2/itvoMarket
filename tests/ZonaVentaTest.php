<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;

final class ZonaVentaTest extends ModeloTestCase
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
        $this->conexion->exec('INSERT INTO vendedores (id_usuario) VALUES (10), (11)');
    }

    #[Test]
    public function guarda_una_ubicacion_valida(): void
    {
        // Arrange
        $ubicacion = [
            'id_vendedor' => 1,
            'latitud' => 17.0622,
            'longitud' => -96.7266,
            'punto_referencia' => 'Frente al teatro',
            'estado_zona' => 'Activo',
        ];

        // Act
        $guardada = ZonaVenta::actualizarUbicacion($ubicacion);

        // Assert
        self::assertTrue($guardada);
        self::assertSame(1, (int) $this->conexion->query('SELECT COUNT(*) FROM zona_venta')->fetchColumn());
    }

    #[Test]
    public function rechaza_coordenadas_invalidas_al_guardar_ubicacion(): void
    {
        // Arrange
        $ubicacion = [
            'id_vendedor' => 1,
            'latitud' => 91,
            'longitud' => -96.7266,
            'punto_referencia' => 'Fuera del rango',
            'estado_zona' => 'Activo',
        ];

        // Act
        // Assert
        $this->expectException(InvalidArgumentException::class);
        ZonaVenta::actualizarUbicacion($ubicacion);
    }

    #[Test]
    public function solo_devuelve_vendedores_activos(): void
    {
        // Arrange
        $this->conexion->exec(
            "INSERT INTO zona_venta (id_vendedor, latitud, longitud, punto_referencia, estado_zona, fecha_hora)
             VALUES (1, 17.0, -96.0, 'Puesto activo', 'Activo', '2026-10-12 10:00:00'),
                    (2, 18.0, -97.0, 'Puesto inactivo', 'Desactivo', '2026-10-12 11:00:00')"
        );

        // Act
        $zonasActivas = ZonaVenta::obtenerActivos();

        // Assert
        self::assertCount(1, $zonasActivas);
        self::assertSame('Activo', $zonasActivas[0]['estado_zona']);
        self::assertSame(1, (int) $zonasActivas[0]['id_vendedor']);
    }

    #[Test]
    public function devuelve_ultima_ubicacion_del_vendedor_aunque_este_inactiva(): void
    {
        // Arrange
        $this->conexion->exec(
            "INSERT INTO zona_venta (id_vendedor, latitud, longitud, punto_referencia, estado_zona, fecha_hora)
             VALUES (1, 17.0622, -96.7266, 'Frente al teatro', 'Desactivo', '2026-10-12 10:00:00')"
        );

        // Act
        $zona = ZonaVenta::obtenerPorVendedor(1);

        // Assert
        self::assertNotNull($zona);
        self::assertSame('Frente al teatro', $zona['punto_referencia']);
        self::assertSame('Desactivo', $zona['estado_zona']);
        self::assertSame(17.0622, (float) $zona['latitud']);
    }

    #[Test]
    public function devuelve_nulo_si_el_vendedor_no_tiene_ubicacion(): void
    {
        // Arrange
        $idVendedor = 1;

        // Act
        $zona = ZonaVenta::obtenerPorVendedor($idVendedor);

        // Assert
        self::assertNull($zona);
    }

    #[Test]
    public function devuelve_estado_guardado_por_vendedor(): void
    {
        // Arrange
        $this->conexion->exec(
            "INSERT INTO zona_venta (id_vendedor, latitud, longitud, punto_referencia, estado_zona, fecha_hora)
             VALUES (1, 17.0, -96.0, 'Puesto', 'Activo', '2026-10-12 10:00:00')"
        );

        // Act
        // Assert
        self::assertSame('Activo', ZonaVenta::obtenerEstadoPorVendedor(1));
        self::assertNull(ZonaVenta::obtenerEstadoPorVendedor(2));
    }

    #[Test]
    public function normaliza_inactivo_y_actualiza_solo_al_vendedor_solicitado(): void
    {
        // Arrange
        $this->conexion->exec(
            "INSERT INTO zona_venta (id_vendedor, latitud, longitud, punto_referencia, estado_zona, fecha_hora)
             VALUES (1, 17.0, -96.0, 'Uno', 'Activo', '2026-10-12 10:00:00'),
                    (2, 18.0, -97.0, 'Dos', 'Activo', '2026-10-12 11:00:00')"
        );

        // Act
        $actualizada = ZonaVenta::actualizarEstadoZona(1, 'Inactivo');

        // Assert
        self::assertTrue($actualizada);
        $estados = $this->conexion->query(
            'SELECT id_vendedor, estado_zona FROM zona_venta ORDER BY id_vendedor'
        )->fetchAll(PDO::FETCH_KEY_PAIR);
        self::assertSame('Desactivo', $estados[1]);
        self::assertSame('Activo', $estados[2]);
    }

    #[Test]
    public function acepta_activo_y_un_estado_ya_guardado_al_actualizar_zona(): void
    {
        // Arrange
        $this->conexion->exec(
            "INSERT INTO zona_venta (id_vendedor, latitud, longitud, punto_referencia, estado_zona, fecha_hora)
             VALUES (1, 17.0, -96.0, 'Puesto', 'Activo', '2026-10-12 10:00:00')"
        );

        // Act
        // Assert
        self::assertTrue(ZonaVenta::actualizarEstadoZona(1, 'Activo'));
        self::assertSame('Activo', ZonaVenta::obtenerEstadoPorVendedor(1));
    }

    #[Test]
    public function rechaza_estado_invalido_o_vendedor_sin_zona(): void
    {
        // Arrange
        $this->conexion->exec(
            "INSERT INTO zona_venta (id_vendedor, latitud, longitud, punto_referencia, estado_zona, fecha_hora)
             VALUES (1, 17.0, -96.0, 'Puesto', 'Activo', '2026-10-12 10:00:00')"
        );

        // Act
        $resultadoEstadoInvalido = ZonaVenta::actualizarEstadoZona(1, 'Disponible');
        $resultadoSinZona = ZonaVenta::actualizarEstadoZona(2, 'Inactivo');

        // Assert
        self::assertFalse($resultadoEstadoInvalido);
        self::assertFalse($resultadoSinZona);
        self::assertSame('Activo', ZonaVenta::obtenerEstadoPorVendedor(1));
    }

    #[Test]
    public function devuelve_falso_ante_error_de_base_de_datos_al_actualizar_estado_zona(): void
    {
        // Arrange
        $this->conexion->exec('DROP TABLE zona_venta');

        // Act
        // Assert
        self::assertFalse(ZonaVenta::actualizarEstadoZona(1, 'Inactivo'));
    }
}
