<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class AlmacenImagenesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        require_once __DIR__ . '/../controllers/CatalogoController.php';
    }

    #[Test]
    public function firma_sig_v4_coincide_con_vector_de_referencia_de_aws_s3(): void
    {
        // Arrange
        $hashCuerpo = hash('sha256', '');

        // Act
        $resultado = AlmacenImagenes::calcularFirmaV4(
            'GET',
            '/test.txt',
            '',
            [
                'host' => 'examplebucket.s3.amazonaws.com',
                'range' => 'bytes=0-9',
                'x-amz-content-sha256' => $hashCuerpo,
                'x-amz-date' => '20130524T000000Z',
            ],
            $hashCuerpo,
            '20130524T000000Z',
            'us-east-1',
            's3',
            'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY'
        );

        // Assert
        self::assertSame(
            'f0e8bdb87c964420e857bd35b5d6ed310bd44f0170aba48dd91039c6036bdb41',
            $resultado['firma']
        );
        self::assertSame(
            'host;range;x-amz-content-sha256;x-amz-date',
            $resultado['encabezados_firmados']
        );
    }

    #[Test]
    public function usa_respaldo_local_si_falla_la_configuracion_de_s3(): void
    {
        // Arrange
        $variables = [
            'ALMACEN_IMAGENES' => 's3',
            'S3_ENDPOINT' => 'https://s3.us-west-2.idrivee2.com',
            'S3_REGION' => 'us-west-2',
            'S3_BUCKET' => 'itvomarket-imagenes',
            'S3_KEY_ID' => '',
            'S3_SECRET' => '',
            'S3_URL_PUBLICA' => 'https://itvomarket-imagenes.s3.us-west-2.idrivee2.com',
        ];
        $valoresAnteriores = [];

        foreach ($variables as $nombre => $valor) {
            $anterior = getenv($nombre);
            $valoresAnteriores[$nombre] = $anterior === false ? null : $anterior;
            putenv($nombre . '=' . $valor);
        }

        $archivoTemporal = tempnam(sys_get_temp_dir(), 'itvo-imagen-');
        self::assertNotFalse($archivoTemporal);
        $imagenPrueba = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l9sAAAAASUVORK5CYII=',
            true
        );
        self::assertNotFalse($imagenPrueba);
        file_put_contents($archivoTemporal, $imagenPrueba);

        try {
            // Act
            $rutaPublica = AlmacenImagenes::guardar($archivoTemporal, 'respaldo.png');
            $rutaLocal = dirname(__DIR__) . '/public/' . $rutaPublica;

            // Assert
            self::assertStringStartsWith('assets/uploads/producto_', $rutaPublica);
            self::assertFileExists($rutaLocal);
            self::assertSame($imagenPrueba, file_get_contents($rutaLocal));
        } finally {
            if (isset($rutaLocal) && is_file($rutaLocal)) {
                unlink($rutaLocal);
            }
            if (is_file($archivoTemporal)) {
                unlink($archivoTemporal);
            }
            foreach ($valoresAnteriores as $nombre => $valorAnterior) {
                if ($valorAnterior === null) {
                    putenv($nombre);
                } else {
                    putenv($nombre . '=' . $valorAnterior);
                }
            }
        }
    }

    #[Test]
    public function acepta_solo_nombres_de_producto_sin_ruta_como_clave_privada(): void
    {
        // Arrange
        // Act
        // Assert
        self::assertTrue(AlmacenImagenes::esClaveProductoSegura('producto_769c79fc633155e2921f3e9f383f6ddd.png'));
        self::assertTrue(AlmacenImagenes::esClaveProductoSegura('producto_769c79fc633155e2921f3e9f383f6ddd.12345678.jpeg'));
        self::assertFalse(AlmacenImagenes::esClaveProductoSegura('../secreto.png'));
        self::assertFalse(AlmacenImagenes::esClaveProductoSegura('productos/producto_769c79fc633155e2921f3e9f383f6ddd.png'));
        self::assertFalse(AlmacenImagenes::esClaveProductoSegura('producto_../../secreto.png'));
    }

    #[Test]
    public function elimina_una_imagen_de_producto_dentro_de_uploads(): void
    {
        // Arrange
        $directorioUploads = dirname(__DIR__) . '/public/assets/uploads';
        if (!is_dir($directorioUploads)) {
            self::assertTrue(mkdir($directorioUploads, 0775, true));
        }

        $nombreArchivo = 'producto_prueba_' . bin2hex(random_bytes(6)) . '.jpg';
        $rutaArchivo = $directorioUploads . DIRECTORY_SEPARATOR . $nombreArchivo;
        self::assertNotFalse(file_put_contents($rutaArchivo, 'imagen de prueba'));

        try {
            // Act
            $eliminada = eliminarImagenProducto('assets/uploads/' . $nombreArchivo);

            // Assert
            self::assertTrue($eliminada);
            self::assertFileDoesNotExist($rutaArchivo);
        } finally {
            if (is_file($rutaArchivo)) {
                unlink($rutaArchivo);
            }
        }
    }

    #[Test]
    public function rechaza_rutas_locales_con_traversal_al_eliminar_imagen_producto(): void
    {
        // Arrange
        // Act
        // Assert
        self::assertFalse(eliminarImagenProducto('assets/uploads/../../config/database.php'));
        self::assertFalse(eliminarImagenProducto('assets/uploads/subdirectorio/producto.jpg'));
    }

    #[Test]
    public function no_interrumpe_al_eliminar_si_no_hay_imagen(): void
    {
        // Arrange
        // Act
        // Assert
        self::assertTrue(eliminarImagenProducto(null));
        self::assertTrue(eliminarImagenProducto(''));
    }

    #[Test]
    public function rechaza_claves_invalidas_de_s3_sin_hacer_solicitudes(): void
    {
        // Arrange
        // Act
        // Assert
        self::assertFalse(AlmacenImagenes::eliminar('../producto.jpg'));
        self::assertFalse(AlmacenImagenes::eliminar('productos/producto_123.jpg'));
    }

    #[Test]
    public function usa_la_ruta_privada_para_una_url_completa_de_objeto_s3_anterior(): void
    {
        // Arrange
        $nombresVariables = ['S3_URL_PUBLICA', 'S3_ENDPOINT'];
        $valoresAnteriores = [];
        foreach ($nombresVariables as $nombre) {
            $anterior = getenv($nombre);
            $valoresAnteriores[$nombre] = $anterior === false ? null : $anterior;
        }

        putenv('S3_URL_PUBLICA=https://itvomarket-imagenes.s3.us-west-2.idrivee2.com');
        putenv('S3_ENDPOINT=https://s3.us-west-2.idrivee2.com');

        try {
            // Act
            $url = CatalogoController::obtenerUrlImagenProducto(
                'https://itvomarket-imagenes.s3.us-west-2.idrivee2.com/productos/producto_769c79fc633155e2921f3e9f383f6ddd.png'
            );

            // Assert
            self::assertSame(
                'index.php?accion=imagen&k=producto_769c79fc633155e2921f3e9f383f6ddd.png',
                $url
            );
        } finally {
            foreach ($valoresAnteriores as $nombre => $valorAnterior) {
                if ($valorAnterior === null) {
                    putenv($nombre);
                } else {
                    putenv($nombre . '=' . $valorAnterior);
                }
            }
        }
    }
}
