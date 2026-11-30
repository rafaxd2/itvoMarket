<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;

require_once __DIR__ . '/../helpers/Validaciones.php';

final class ValidacionesTest extends ModeloTestCase
{
    #[Test]
    public function normaliza_y_valida_correos_gmail_permitidos(): void
    {
        // Arrange
        // Act
        // Assert
        self::assertSame('a@gmail.com', normalizarCorreoGmail('a@gmail.com'));
        self::assertSame('a@gmail.com', normalizarCorreoGmail('A@Gmail.com '));
    }

    #[Test]
    public function rechaza_correos_gmail_con_formato_invalido(): void
    {
        // Arrange
        $correosInvalidos = [
            'a@gmail.com.xd',
            'a@gmail.com.',
            'a@gmail',
            '@gmail.com',
            'a b@gmail.com',
            'a@outlook.com',
            '',
            str_repeat('a', 245) . '@gmail.com',
        ];

        // Act
        foreach ($correosInvalidos as $correo) {
            // Assert
            self::assertNull(normalizarCorreoGmail($correo), 'Se aceptó el correo inválido: ' . $correo);
        }
    }

    #[Test]
    public function valida_nombre_producto_sin_cambiar_regla_de_obligatoriedad(): void
    {
        // Arrange
        // Act
        // Assert
        self::assertSame('', validarNombreProducto('Producto válido'));
        self::assertSame('El nombre del producto es obligatorio.', validarNombreProducto('   '));
    }

    #[Test]
    public function valida_precio_positivo_finito_dentro_del_maximo_y_con_dos_decimales(): void
    {
        // Arrange
        // Act
        // Assert
        self::assertSame('', validarPrecioProducto('12.50'));
        self::assertSame('', validarPrecioProducto('0.01'));
        self::assertSame('', validarPrecioProducto('9999.99'));
        self::assertSame('El precio debe ser un número positivo.', validarPrecioProducto('0'));
        self::assertSame('El precio debe ser un número positivo.', validarPrecioProducto('no es número'));
        self::assertSame('El precio debe ser un número positivo.', validarPrecioProducto('1e9999'));
        self::assertSame('El precio debe ser un número positivo.', validarPrecioProducto('10000'));
        self::assertSame('El precio debe ser un número positivo.', validarPrecioProducto('12.345'));
    }

    #[Test]
    public function valida_formato_y_estado_de_imagen_de_producto(): void
    {
        // Arrange
        // Act
        // Assert
        self::assertSame('', validarImagenProducto([
            'error' => UPLOAD_ERR_OK,
            'name' => 'producto.JPG',
        ]));
        self::assertSame(
            'Debes seleccionar una imagen en formato jpg o png.',
            validarImagenProducto(null)
        );
        self::assertSame(
            'Debes seleccionar una imagen en formato jpg o png.',
            validarImagenProducto(['error' => UPLOAD_ERR_NO_FILE, 'name' => ''])
        );
        self::assertSame(
            'La imagen debe tener formato jpg o png.',
            validarImagenProducto(['error' => UPLOAD_ERR_OK, 'name' => 'producto.gif'])
        );
    }
}
