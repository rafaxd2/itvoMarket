<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;

final class UsuarioTest extends ModeloTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->conexion->exec(
            'CREATE TABLE usuario (
                id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,
                nombre TEXT NOT NULL,
                correo TEXT NOT NULL UNIQUE,
                contrasena TEXT NOT NULL,
                rol TEXT NOT NULL,
                fecha_registro TEXT NOT NULL,
                token_reset TEXT NULL,
                token_expira TEXT NULL
            )'
        );
    }

    #[Test]
    public function codigo_se_guarda_como_hash_y_expira_en_quince_minutos(): void
    {
        // Arrange
        $idUsuario = Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);

        // Act
        $codigo = Usuario::generarCodigoRestablecimiento('ana@gmail.com');
        $usuario = $this->conexion->query(
            'SELECT token_reset, token_expira FROM usuario WHERE id_usuario = ' . $idUsuario
        )->fetch();
        $vencimientoEsperado = $this->conexion->query("SELECT datetime('now', '+15 minutes')")->fetchColumn();

        // Assert
        self::assertIsString($codigo);
        self::assertMatchesRegularExpression('/\A[0-9]{6}\z/', $codigo);
        self::assertSame(hash('sha256', $idUsuario . ':' . $codigo), $usuario['token_reset']);
        self::assertSame($vencimientoEsperado, $usuario['token_expira']);
    }

    #[Test]
    public function acepta_codigo_valido_y_rechaza_codigo_incorrecto_o_vencido(): void
    {
        // Arrange
        Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);
        $codigo = Usuario::generarCodigoRestablecimiento('ana@gmail.com');

        // Act
        // Assert
        self::assertNotNull(Usuario::buscarPorCodigoRestablecimiento('ana@gmail.com', $codigo));
        self::assertNull(Usuario::buscarPorCodigoRestablecimiento('ana@gmail.com', '123456'));
        self::assertNull(Usuario::buscarPorCodigoRestablecimiento('ana@gmail.com', '12345'));

        // Arrange
        // Act
        $this->conexion->exec("UPDATE usuario SET token_expira = '2000-01-01 00:00:00'");

        // Assert
        self::assertNull(Usuario::buscarPorCodigoRestablecimiento('ana@gmail.com', $codigo));
    }

    #[Test]
    public function reemplaza_el_codigo_anterior_con_un_codigo_nuevo(): void
    {
        // Arrange
        Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);
        $codigoAnterior = Usuario::generarCodigoRestablecimiento('ana@gmail.com');
        $codigoNuevo = Usuario::generarCodigoRestablecimiento('ana@gmail.com');

        // Act
        if ($codigoAnterior !== $codigoNuevo) {
            self::assertNull(Usuario::buscarPorCodigoRestablecimiento('ana@gmail.com', $codigoAnterior));
        }

        // Assert
        self::assertNotNull(Usuario::buscarPorCodigoRestablecimiento('ana@gmail.com', $codigoNuevo));
    }

    #[Test]
    public function actualizar_contrasena_consume_codigo_y_guarda_hash(): void
    {
        // Arrange
        $idUsuario = Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);
        $codigo = Usuario::generarCodigoRestablecimiento('ana@gmail.com');

        // Act
        $resultado = Usuario::actualizarContrasena($idUsuario, $codigo, 'NuevaClave123');

        // Assert
        self::assertTrue($resultado);
        $usuario = Usuario::buscarPorCorreo('ana@gmail.com');
        self::assertTrue(password_verify('NuevaClave123', $usuario['contrasena']));
        self::assertNull($usuario['token_reset']);
        self::assertNull($usuario['token_expira']);
        self::assertNull(Usuario::buscarPorCodigoRestablecimiento('ana@gmail.com', $codigo));
    }

    #[Test]
    public function invalida_codigo_y_limpia_hash_y_expiracion(): void
    {
        // Arrange
        Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);
        Usuario::generarCodigoRestablecimiento('ana@gmail.com');

        // Act
        Usuario::invalidarCodigoRestablecimiento('ana@gmail.com');

        // Assert
        $usuario = Usuario::buscarPorCorreo('ana@gmail.com');
        self::assertNull($usuario['token_reset']);
        self::assertNull($usuario['token_expira']);
    }

    #[Test]
    public function crea_un_usuario_con_datos_validos(): void
    {
        // Arrange
        $contrasena = password_hash('Secreto123', PASSWORD_DEFAULT);
        $datos = [
            'nombre' => '  Ana  ',
            'correo' => ' ANA@GMAIL.COM ',
            'contrasena' => $contrasena,
            'rol' => 'comprador',
        ];

        // Act
        $idUsuario = Usuario::crear($datos);

        // Assert
        self::assertGreaterThan(0, $idUsuario);
        self::assertSame('ana@gmail.com', Usuario::buscarPorCorreo('ana@gmail.com')['correo']);
    }

    #[Test]
    public function rechaza_un_usuario_con_correo_duplicado(): void
    {
        // Arrange
        $datos = [
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ];
        Usuario::crear($datos);

        // Act
        // Assert
        $this->expectException(DomainException::class);
        Usuario::crear($datos);
    }

    #[Test]
    public function rechaza_campos_faltantes_al_crear_usuario(): void
    {
        // Arrange
        $datos = [
            'nombre' => '',
            'correo' => '',
            'contrasena' => '',
            'rol' => 'comprador',
        ];

        // Assert
        $this->expectException(InvalidArgumentException::class);

        // Act
        Usuario::crear($datos);
    }

    #[Test]
    public function rechaza_rol_faltante_al_crear_usuario(): void
    {
        // Arrange
        $datos = [
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
        ];

        // Assert
        $this->expectException(InvalidArgumentException::class);

        // Act
        Usuario::crear($datos);
    }

    #[Test]
    public function rechaza_correo_invalido_al_crear_usuario(): void
    {
        // Arrange
        $datos = [
            'nombre' => 'Ana',
            'correo' => 'correo-invalido',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ];

        // Assert
        $this->expectException(InvalidArgumentException::class);

        // Act
        Usuario::crear($datos);
    }

    #[Test]
    public function rechaza_dominio_que_tiene_gmail_com_como_sufijo(): void
    {
        // Arrange
        $datos = [
            'nombre' => 'Ana',
            'correo' => 'erainpluna@gmail.com.xd',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ];

        // Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El correo electrónico debe pertenecer a @gmail.com.');

        // Act
        Usuario::crear($datos);
    }

    #[Test]
    public function rechaza_otros_dominios_validos_al_crear_usuario(): void
    {
        // Arrange
        $datos = [
            'nombre' => 'Ana',
            'correo' => 'ana@example.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ];

        // Act
        // Assert
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('El correo electrónico debe pertenecer a @gmail.com.');

        Usuario::crear($datos);
    }

    #[Test]
    public function acepta_credenciales_correctas_al_iniciar_sesion(): void
    {
        // Arrange
        Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);

        // Act
        $usuario = Usuario::verificarCredenciales('ana@gmail.com', 'Secreto123');

        // Assert
        self::assertNotNull($usuario);
    }   

    #[Test]
    public function rechaza_credenciales_incorrectas_al_iniciar_sesion(): void
    {
        // Arrange
        Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);

        // Act
        $usuarioConContrasenaIncorrecta = Usuario::verificarCredenciales('ana@gmail.com', 'incorrecta');
        $usuarioInexistente = Usuario::verificarCredenciales('inexistente@gmail.com', 'Secreto123');

        // Assert
        self::assertNull($usuarioConContrasenaIncorrecta);
        self::assertNull($usuarioInexistente);
    }
}
