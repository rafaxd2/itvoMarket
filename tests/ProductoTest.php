<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;

final class ProductoTest extends ModeloTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->conexion->exec(
            'CREATE TABLE categorias (
                id_categoria INTEGER PRIMARY KEY AUTOINCREMENT,
                tipo_categoria TEXT NOT NULL
            )'
        );
        $this->conexion->exec(
            'CREATE TABLE productos (
                id_producto INTEGER PRIMARY KEY AUTOINCREMENT,
                id_vendedor INTEGER NOT NULL,
                id_categoria INTEGER NOT NULL,
                id_estado INTEGER NOT NULL,
                id_condicion INTEGER NOT NULL,
                id_estado_ubicacion INTEGER NOT NULL,
                nombre TEXT NOT NULL,
                descripcion_producto TEXT NOT NULL,
                precio REAL NOT NULL,
                imagen_producto TEXT NOT NULL
            )'
        );
        $this->conexion->exec(
            'CREATE TABLE calificacion_producto (
                id_calificacion_producto INTEGER PRIMARY KEY AUTOINCREMENT,
                id_usuario INTEGER NOT NULL,
                id_producto INTEGER NOT NULL,
                puntuacion INTEGER NOT NULL,
                comentario TEXT NULL,
                fecha TEXT NULL
            )'
        );
        $this->conexion->exec(
            'CREATE TABLE usuario (
                id_usuario INTEGER PRIMARY KEY,
                nombre TEXT NOT NULL
            )'
        );
        $this->conexion->exec(
            'CREATE TABLE vendedores (
                id_vendedor INTEGER PRIMARY KEY,
                id_usuario INTEGER NOT NULL
            )'
        );
        $this->conexion->exec(
            'CREATE TABLE estado_producto (
                id_estado INTEGER PRIMARY KEY,
                nombre_estado TEXT NOT NULL
            )'
        );
        $this->conexion->exec(
            'CREATE TABLE condicion_producto (
                id_condicion INTEGER PRIMARY KEY,
                nombre_condicion TEXT NOT NULL
            )'
        );
        $this->conexion->exec("INSERT INTO categorias (tipo_categoria) VALUES ('Comida'), ('Bebida')");
        $this->conexion->exec("INSERT INTO usuario (id_usuario, nombre) VALUES (1, 'Ana')");
        $this->conexion->exec("INSERT INTO vendedores (id_vendedor, id_usuario) VALUES (1, 1)");
        $this->conexion->exec("INSERT INTO estado_producto (id_estado, nombre_estado) VALUES (1, 'Disponible')");
        $this->conexion->exec("INSERT INTO condicion_producto (id_condicion, nombre_condicion) VALUES (1, 'Nuevo')");
    }

    #[Test]
    public function crea_un_producto_valido(): void
    {
        // Arrange
        $datos = [
            'id_vendedor' => 3,
            'id_categoria' => 1,
            'nombre' => 'Torta',
            'descripcion_producto' => 'Torta de frijol',
            'precio' => 32.5,
            'imagen_producto' => 'assets/uploads/torta.jpg',
        ];

        // Act
        $idProducto = Producto::crear($datos);

        // Assert
        self::assertGreaterThan(0, $idProducto);
        self::assertSame('Torta', $this->conexion->query('SELECT nombre FROM productos')->fetchColumn());
    }

    #[Test]
    public function rechaza_un_producto_con_precio_invalido(): void
    {
        // Arrange
        $datos = $this->datosProducto();
        $datos['precio'] = -1;

        // Act
        // Assert
        $this->expectException(InvalidArgumentException::class);
        Producto::crear($datos);
    }

    #[Test]
    public function rechaza_precio_no_numerico_al_crear_producto(): void
    {
        // Arrange
        $datos = $this->datosProducto();
        $datos['precio'] = 'no es un precio';

        // Assert
        $this->expectException(InvalidArgumentException::class);

        // Act
        Producto::crear($datos);
    }

    #[Test]
    public function rechaza_un_producto_con_nombre_vacio(): void
    {
        // Arrange
        $datos = $this->datosProducto();
        $datos['nombre'] = ' ';

        // Act
        // Assert
        $this->expectException(InvalidArgumentException::class);
        Producto::crear($datos);
    }

    #[Test]
    public function permite_crear_un_producto_sin_imagen_si_el_almacenamiento_no_esta_disponible(): void
    {
        // Arrange
        $datos = $this->datosProducto();
        $datos['imagen_producto'] = '';

        // Act
        $idProducto = Producto::crear($datos);

        // Assert
        self::assertGreaterThan(0, $idProducto);
        self::assertSame('', $this->conexion->query('SELECT imagen_producto FROM productos')->fetchColumn());
    }

    #[Test]
    public function valida_formato_de_imagen(): void
    {
        // Arrange
        // Act
        // Assert
        self::assertTrue(Producto::validarFormatoImagen('producto.JPG'));
        self::assertTrue(Producto::validarFormatoImagen('producto.png'));
        self::assertFalse(Producto::validarFormatoImagen('producto.gif'));
        self::assertFalse(Producto::validarFormatoImagen('producto'));
    }

    #[Test]
    public function busca_texto_en_nombre_y_descripcion_del_catalogo(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol y queso', 1);
        $this->insertarProductoCatalogo(2, 'Agua fresca', 'Torta de jamaica', 2);
        $this->insertarProductoCatalogo(3, 'Galleta', 'Avena y miel', 1);

        // Act
        $productos = Producto::listarCatalogo('Torta', null);

        // Assert
        self::assertSame(['Agua fresca', 'Torta'], array_column($productos, 'nombre'));
    }

    #[Test]
    public function filtra_el_catalogo_por_categoria(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol y queso', 1);
        $this->insertarProductoCatalogo(2, 'Agua fresca', 'Horchata', 2);

        // Act
        $productos = Producto::listarCatalogo(null, 2);

        // Assert
        self::assertSame(['Agua fresca'], array_column($productos, 'nombre'));
    }

    #[Test]
    public function combina_texto_y_categoria_con_and_en_el_catalogo(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol', 1);
        $this->insertarProductoCatalogo(2, 'Torta de agua', 'Bebida', 2);
        $this->insertarProductoCatalogo(3, 'Agua fresca', 'Torta de jamaica', 2);

        // Act
        $productos = Producto::listarCatalogo('Torta', 2);

        // Assert
        self::assertSame(['Agua fresca', 'Torta de agua'], array_column($productos, 'nombre'));
    }

    #[Test]
    public function trata_el_porcentaje_como_texto_literal_en_el_catalogo(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Dulce 100%', 'Azúcar', 1);
        $this->insertarProductoCatalogo(2, 'Dulce 100 chocolate', 'Azúcar', 1);

        // Act
        $productos = Producto::listarCatalogo('%', null);

        // Assert
        self::assertSame(['Dulce 100%'], array_column($productos, 'nombre'));
    }

    #[Test]
    public function trata_guion_bajo_como_texto_literal_en_catalogo(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Pan_cito', 'Pan dulce', 1);
        $this->insertarProductoCatalogo(2, 'Pancito', 'Pan dulce', 1);

        // Act
        $productos = Producto::listarCatalogo('_', null);

        // Assert
        self::assertSame(['Pan_cito'], array_column($productos, 'nombre'));
    }

    #[Test]
    public function trata_barra_invertida_como_texto_literal_en_catalogo(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Botana\\Chile', 'Picante', 1);
        $this->insertarProductoCatalogo(2, 'Botana Chile', 'Picante', 1);

        // Act
        $productos = Producto::listarCatalogo('\\', null);

        // Assert
        self::assertSame(['Botana\\Chile'], array_column($productos, 'nombre'));
    }

    #[Test]
    public function devuelve_un_arreglo_vacio_cuando_no_hay_coincidencias_en_el_catalogo(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol y queso', 1);

        // Act
        $productos = Producto::listarCatalogo('No existe', null);

        // Assert
        self::assertSame([], $productos);
    }

    #[Test]
    public function devuelve_todas_las_publicaciones_sin_filtros(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol y queso', 1);
        $this->insertarProductoCatalogo(2, 'Agua fresca', 'Horchata', 2);

        // Act
        $productos = Producto::listarCatalogo('', null);

        // Assert
        self::assertSame(['Agua fresca', 'Torta'], array_column($productos, 'nombre'));
    }

    #[Test]
    public function devuelve_detalle_con_producto_vendedor_estado_y_condicion(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol y queso', 1);

        // Act
        $producto = Producto::buscarDetalleCatalogo('1');

        // Assert
        self::assertNotNull($producto);
        self::assertSame('Torta', $producto['nombre']);
        self::assertSame('Comida', $producto['categoria']);
        self::assertSame('Ana', $producto['nombre_vendedor']);
        self::assertSame('Disponible', $producto['estado']);
        self::assertSame('Nuevo', $producto['condicion']);
    }

    #[Test]
    public function devuelve_nulo_si_el_producto_no_existe_en_detalle_catalogo(): void
    {
        // Arrange
        $idProducto = 999;

        // Act
        $producto = Producto::buscarDetalleCatalogo($idProducto);

        // Assert
        self::assertNull($producto);
    }

    #[Test]
    public function rechaza_un_id_no_numerico_en_el_detalle_del_catalogo(): void
    {
        // Arrange
        $idProducto = 'no-es-un-id';

        // Act
        $producto = Producto::buscarDetalleCatalogo($idProducto);

        // Assert
        self::assertNull($producto);
    }

    #[Test]
    public function lista_productos_del_vendedor_con_categoria_sin_ajenos(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol', 1);
        $this->conexion->exec(
            "INSERT INTO productos (
                id_producto, id_vendedor, id_categoria, id_estado, id_condicion,
                id_estado_ubicacion, nombre, descripcion_producto, precio, imagen_producto
            ) VALUES (2, 2, 2, 1, 1, 1, 'Agua', 'Horchata', 15, '')"
        );

        // Act
        $productos = Producto::listarPorVendedor(1);

        // Assert
        self::assertCount(1, $productos);
        self::assertSame('Comida', $productos[0]['categoria']);
    }

    #[Test]
    public function requiere_coincidencia_de_propietario_al_obtener_producto(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol', 1);

        // Act
        // Assert
        self::assertSame('Torta', Producto::obtenerPorIdYVendedor(1, 1)['nombre']);
        self::assertNull(Producto::obtenerPorIdYVendedor(1, 2));
        self::assertNull(Producto::obtenerPorIdYVendedor(0, 1));
    }

    #[Test]
    public function actualiza_solo_los_campos_permitidos_del_producto_del_propietario(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol', 1);

        // Act
        $actualizado = Producto::actualizarProducto(1, 1, [
            'nombre' => 'Torta nueva',
            'precio' => '42.50',
            'descripcion_producto' => 'Frijol y queso',
            'id_categoria' => 2,
            'imagen_producto' => 'assets/uploads/nueva.jpg',
        ]);

        // Assert
        self::assertTrue($actualizado);
        $producto = $this->conexion->query('SELECT * FROM productos WHERE id_producto = 1')->fetch();
        self::assertSame('Torta nueva', $producto['nombre']);
        self::assertSame(42.5, (float) $producto['precio']);
        self::assertSame(2, (int) $producto['id_categoria']);
        self::assertSame('assets/uploads/nueva.jpg', $producto['imagen_producto']);
        self::assertSame(1, (int) $producto['id_estado']);
        self::assertSame(1, (int) $producto['id_condicion']);
        self::assertSame(1, (int) $producto['id_estado_ubicacion']);
    }

    #[Test]
    public function rechaza_categoria_inexistente_o_propietario_ajeno_al_actualizar_producto(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol', 1);
        $datos = [
            'nombre' => 'Torta nueva',
            'precio' => '42.50',
            'descripcion_producto' => 'Nueva',
            'id_categoria' => 1,
            'imagen_producto' => '',
        ];

        // Act
        // Assert
        self::assertFalse(Producto::actualizarProducto(1, 2, $datos));
        $datos['id_categoria'] = 999;
        self::assertFalse(Producto::actualizarProducto(1, 1, $datos));
        self::assertSame('Torta', $this->conexion->query('SELECT nombre FROM productos')->fetchColumn());
    }

    #[Test]
    public function elimina_calificaciones_y_producto_en_la_misma_operacion(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol', 1);
        $this->conexion->exec(
            "INSERT INTO calificacion_producto (id_usuario, id_producto, puntuacion)
             VALUES (1, 1, 5)"
        );

        // Act
        $eliminado = Producto::eliminarProducto(1, 1);

        // Assert
        self::assertTrue($eliminado);
        self::assertSame(0, (int) $this->conexion->query('SELECT COUNT(*) FROM productos')->fetchColumn());
        self::assertSame(0, (int) $this->conexion->query('SELECT COUNT(*) FROM calificacion_producto')->fetchColumn());
    }

    #[Test]
    public function no_elimina_publicacion_de_otro_vendedor(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol', 1);

        // Act
        // Assert
        self::assertFalse(Producto::eliminarProducto(1, 2));
        self::assertSame(1, (int) $this->conexion->query('SELECT COUNT(*) FROM productos')->fetchColumn());
    }

    #[Test]
    public function revierte_las_calificaciones_si_falla_el_borrado_del_producto(): void
    {
        // Arrange
        $this->insertarProductoCatalogo(1, 'Torta', 'Frijol', 1);
        $this->conexion->exec(
            "INSERT INTO calificacion_producto (id_usuario, id_producto, puntuacion)
             VALUES (1, 1, 5)"
        );
        $this->conexion->exec(
            "CREATE TRIGGER rechazar_eliminacion_producto
             BEFORE DELETE ON productos
             BEGIN
                 SELECT RAISE(FAIL, 'error de prueba');
             END"
        );

        // Act
        $eliminado = Producto::eliminarProducto(1, 1);

        // Assert
        self::assertFalse($eliminado);
        self::assertSame(1, (int) $this->conexion->query('SELECT COUNT(*) FROM productos')->fetchColumn());
        self::assertSame(1, (int) $this->conexion->query('SELECT COUNT(*) FROM calificacion_producto')->fetchColumn());
    }

    private function insertarProductoCatalogo(int $id, string $nombre, string $descripcion, int $idCategoria): void
    {
        $consulta = $this->conexion->prepare(
            'INSERT INTO productos (
                id_producto, id_vendedor, id_categoria, id_estado, id_condicion,
                id_estado_ubicacion, nombre, descripcion_producto, precio, imagen_producto
            ) VALUES (
                :id_producto, 1, :id_categoria, 1, 1, 1, :nombre, :descripcion, 25.00, ""
            )'
        );
        $consulta->execute([
            ':id_producto' => $id,
            ':id_categoria' => $idCategoria,
            ':nombre' => $nombre,
            ':descripcion' => $descripcion,
        ]);
    }

    private function datosProducto(): array
    {
        return [
            'id_vendedor' => 3,
            'id_categoria' => 1,
            'nombre' => 'Torta',
            'descripcion_producto' => 'Torta de frijol',
            'precio' => 32.5,
            'imagen_producto' => 'assets/uploads/torta.jpg',
        ];
    }
}
