<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\Test;

final class RecuperacionContrasenaTest extends ModeloTestCase
{
    private string|false $modoCorreoAnterior = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->modoCorreoAnterior = getenv('MAIL_MODO');
        putenv('MAIL_MODO=log');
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
        require_once __DIR__ . '/../controllers/AuthController.php';

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'POST';
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        if ($this->modoCorreoAnterior === false) {
            putenv('MAIL_MODO');
        } else {
            putenv('MAIL_MODO=' . $this->modoCorreoAnterior);
        }
        parent::tearDown();
    }

    #[Test]
    public function cinco_codigos_incorrectos_invalidan_el_hash_y_solicitan_otro_codigo(): void
    {
        // Arrange
        Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);
        $codigoCorrecto = Usuario::generarCodigoRestablecimiento('ana@gmail.com');
        $codigoIncorrecto = $codigoCorrecto === '000000' ? '000001' : '000000';
        $_SESSION['recuperacion_correo'] = 'ana@gmail.com';
        $_SESSION['recuperacion_solicitud_valida'] = true;
        $_SESSION['recuperacion_intentos'] = 0;
        $_POST = ['codigo' => $codigoIncorrecto];

        // Act
        for ($intento = 0; $intento < 5; $intento++) {
            (new AuthController())->verificarCodigoRecuperacion();
        }

        // Assert
        $usuario = Usuario::buscarPorCorreo('ana@gmail.com');
        self::assertSame(5, $_SESSION['recuperacion_intentos']);
        self::assertTrue($_SESSION['recuperacion_bloqueada']);
        self::assertSame('ana@gmail.com', $_SESSION['recuperacion_correo']);
        self::assertNull($usuario['token_reset']);
        self::assertNull($usuario['token_expira']);
    }

    #[Test]
    public function codigo_valido_marca_sesion_verificada_sin_guardarlo_en_claro(): void
    {
        // Arrange
        Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);
        $codigo = Usuario::generarCodigoRestablecimiento('ana@gmail.com');
        $_SESSION['recuperacion_correo'] = 'ana@gmail.com';
        $_SESSION['recuperacion_solicitud_valida'] = true;
        $_POST = ['codigo' => $codigo];

        // Act
        (new AuthController())->verificarCodigoRecuperacion();

        // Assert
        self::assertTrue($_SESSION['recuperacion_codigo_verificado']);
        self::assertSame(
            hash('sha256', 1 . ':' . $codigo),
            $_SESSION['recuperacion_hash_verificado']
        );
        self::assertArrayNotHasKey('codigo', $_SESSION);
    }

    #[Test]
    public function guarda_nueva_contrasena_solo_tras_verificar_codigo(): void
    {
        // Arrange
        $idUsuario = Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);
        $codigo = Usuario::generarCodigoRestablecimiento('ana@gmail.com');
        $hashCodigo = hash('sha256', $idUsuario . ':' . $codigo);
        $_SESSION['recuperacion_correo'] = 'ana@gmail.com';
        $_SESSION['recuperacion_solicitud_valida'] = true;
        $_SESSION['recuperacion_codigo_verificado'] = true;
        $_SESSION['recuperacion_hash_verificado'] = $hashCodigo;
        $_POST = [
            'contrasena' => 'NuevaClave123',
            'confirmar_contrasena' => 'NuevaClave123',
        ];

        // Act
        (new AuthController())->guardarNuevaContrasena();

        // Assert
        $usuario = Usuario::buscarPorCorreo('ana@gmail.com');
        self::assertTrue(password_verify('NuevaClave123', $usuario['contrasena']));
        self::assertNull($usuario['token_reset']);
        self::assertNull($usuario['token_expira']);
        self::assertArrayNotHasKey('recuperacion_correo', $_SESSION);
        self::assertArrayNotHasKey('recuperacion_codigo_verificado', $_SESSION);
    }

    #[Test]
    public function muestra_seis_casillas_y_correo_en_pantalla_codigo(): void
    {
        // Arrange
        $_SESSION['recuperacion_correo'] = 'ana@gmail.com';
        $_SESSION['recuperacion_solicitud_valida'] = true;

        // Act
        ob_start();
        (new AuthController())->mostrarRestablecer();
        $html = ob_get_clean();

        // Assert
        self::assertStringContainsString('Revisa tu correo', $html);
        self::assertStringContainsString('ana@gmail.com', $html);
        self::assertSame(6, substr_count($html, 'data-code-digit'));
        self::assertStringContainsString('inputmode="numeric"', $html);
        self::assertStringContainsString('autocomplete="one-time-code"', $html);
        self::assertStringContainsString('<noscript>', $html);
        self::assertStringContainsString('name="codigo"', $html);
        self::assertStringContainsString('Reenviar código', $html);
        self::assertStringContainsString('Corregir correo', $html);
    }

    #[Test]
    public function revalida_codigo_en_base_de_datos_en_pantalla_nueva_contrasena(): void
    {
        // Arrange
        $idUsuario = Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);
        $codigo = Usuario::generarCodigoRestablecimiento('ana@gmail.com');
        $_SESSION['recuperacion_correo'] = 'ana@gmail.com';
        $_SESSION['recuperacion_solicitud_valida'] = true;
        $_SESSION['recuperacion_codigo_verificado'] = true;
        $_SESSION['recuperacion_hash_verificado'] = hash('sha256', $idUsuario . ':' . $codigo);

        // Act
        ob_start();
        (new AuthController())->mostrarNuevaContrasena();
        $html = ob_get_clean();

        // Assert
        self::assertStringContainsString('Crea tu nueva contraseña', $html);

        // Arrange
        $this->conexion->exec("UPDATE usuario SET token_expira = '2000-01-01 00:00:00'");

        // Act
        ob_start();
        (new AuthController())->mostrarNuevaContrasena();
        $htmlVencido = ob_get_clean();

        // Assert
        self::assertSame('', $htmlVencido);
        self::assertArrayNotHasKey('recuperacion_codigo_verificado', $_SESSION);
        self::assertSame('Código incorrecto o vencido', $_SESSION['recuperacion_error_codigo']);
    }

    #[Test]
    public function respeta_el_intervalo_minimo_de_sesenta_segundos_al_reenviar(): void
    {
        // Arrange
        Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);
        $codigo = Usuario::generarCodigoRestablecimiento('ana@gmail.com');
        $hashOriginal = hash('sha256', 1 . ':' . $codigo);
        $_SESSION['recuperacion_correo'] = 'ana@gmail.com';
        $_SESSION['recuperacion_solicitud_valida'] = true;
        $_SESSION['recuperacion_ultimo_envio'] = time();

        // Act
        (new AuthController())->reenviarCodigoRecuperacion();

        // Assert
        $usuario = Usuario::buscarPorCorreo('ana@gmail.com');
        self::assertSame($hashOriginal, $usuario['token_reset']);
        self::assertStringContainsString('Podrás solicitar otro código', $_SESSION['recuperacion_mensaje_reenvio']);
    }

    #[Test]
    public function limpia_estado_y_conserva_valor_al_corregir_correo(): void
    {
        // Arrange
        $_SESSION['recuperacion_correo'] = 'ana@gmail.com';
        $_SESSION['recuperacion_intentos'] = 3;
        $_SESSION['recuperacion_codigo_verificado'] = true;

        // Act
        (new AuthController())->corregirCorreoRecuperacion();

        // Assert
        self::assertArrayNotHasKey('recuperacion_correo', $_SESSION);
        self::assertArrayNotHasKey('recuperacion_intentos', $_SESSION);
        self::assertArrayNotHasKey('recuperacion_codigo_verificado', $_SESSION);
        self::assertSame('ana@gmail.com', $_SESSION['correo_recuperacion_edicion']);
    }

    #[Test]
    public function rechaza_correo_invalido_al_solicitar_restablecimiento_sin_consultar_base(): void
    {
        // Arrange
        $this->conexion->exec('DROP TABLE usuario');
        $_POST = ['correo' => 'a@gmail.com.xd'];

        // Act
        ob_start();
        (new AuthController())->solicitarRestablecimiento();
        $html = ob_get_clean();

        // Assert
        self::assertStringContainsString(
            'Ingresa un correo válido de Gmail (ejemplo: nombre@gmail.com)',
            $html
        );
        self::assertStringContainsString('value="a@gmail.com.xd"', $html);
        self::assertArrayNotHasKey('recuperacion_correo', $_SESSION);
    }

    #[Test]
    public function rechaza_correo_de_sesion_invalido_al_reenviar_sin_consultar_base(): void
    {
        // Arrange
        $this->conexion->exec('DROP TABLE usuario');
        $_SESSION['recuperacion_correo'] = 'a@gmail.com.xd';
        $_SESSION['recuperacion_solicitud_valida'] = true;

        // Act
        (new AuthController())->reenviarCodigoRecuperacion();

        // Assert
        self::assertSame('a@gmail.com.xd', $_SESSION['correo_recuperacion_edicion']);
        self::assertSame(
            'Ingresa un correo válido de Gmail (ejemplo: nombre@gmail.com)',
            $_SESSION['correo_recuperacion_error_edicion']
        );
        self::assertArrayNotHasKey('recuperacion_correo', $_SESSION);
    }

    #[Test]
    public function muestra_error_y_conserva_valor_al_corregir_correo_invalido(): void
    {
        // Arrange
        $_SESSION['recuperacion_correo'] = 'a@gmail.com.xd';

        // Act
        (new AuthController())->corregirCorreoRecuperacion();
        $_SERVER['REQUEST_METHOD'] = 'GET';
        ob_start();
        (new AuthController())->solicitarRestablecimiento();
        $html = ob_get_clean();

        // Assert
        self::assertStringContainsString(
            'Ingresa un correo válido de Gmail (ejemplo: nombre@gmail.com)',
            $html
        );
        self::assertStringContainsString('value="a@gmail.com.xd"', $html);
    }

    #[Test]
    public function genera_codigo_y_avanza_a_pantalla_de_codigo_para_correo_registrado(): void
    {
        // Arrange
        Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);
        $_POST = ['correo' => 'Ana@Gmail.com '];
        // Act
        (new AuthController())->solicitarRestablecimiento();

        // Assert
        self::assertSame('ana@gmail.com', $_SESSION['recuperacion_correo']);
        self::assertTrue($_SESSION['recuperacion_solicitud_valida']);
        self::assertNotNull(Usuario::buscarPorCorreo('ana@gmail.com')['token_reset']);

        // Act
        ob_start();
        (new AuthController())->mostrarRestablecer();
        $html = ob_get_clean();

        // Assert
        self::assertStringContainsString('Revisa tu correo', $html);
        self::assertStringContainsString(
            'Enviamos un código de 6 dígitos a este correo. Ingrésalo aquí para crear una nueva contraseña.',
            $html
        );
    }

    #[Test]
    public function no_envia_correo_ni_genera_codigo_para_un_correo_no_registrado(): void
    {
        // Arrange
        $_POST = ['correo' => 'desconocido@gmail.com'];

        // Act
        ob_start();
        (new AuthController())->solicitarRestablecimiento();
        $html = ob_get_clean();

        // Assert
        self::assertStringContainsString(
            'Este correo no está registrado. Verifica que sea el mismo con el que creaste tu cuenta.',
            $html
        );
        self::assertStringContainsString('value="desconocido@gmail.com"', $html);
        self::assertArrayNotHasKey('recuperacion_correo', $_SESSION);
        self::assertArrayNotHasKey('recuperacion_solicitud_valida', $_SESSION);
        self::assertSame(0, (int) $this->conexion->query('SELECT COUNT(*) FROM usuario')->fetchColumn());
    }

    #[Test]
    public function no_crea_solicitud_de_recuperacion_para_correo_corregido_no_registrado(): void
    {
        // Arrange
        $_SESSION['recuperacion_correo'] = 'ana@gmail.com';
        $_SESSION['recuperacion_solicitud_valida'] = true;
        (new AuthController())->corregirCorreoRecuperacion();
        $_POST = ['correo' => 'desconocido@gmail.com'];

        // Act
        ob_start();
        (new AuthController())->solicitarRestablecimiento();
        $html = ob_get_clean();

        // Assert
        self::assertStringContainsString(
            'Este correo no está registrado. Verifica que sea el mismo con el que creaste tu cuenta.',
            $html
        );
        self::assertArrayNotHasKey('recuperacion_correo', $_SESSION);
        self::assertArrayNotHasKey('recuperacion_solicitud_valida', $_SESSION);
    }

    #[Test]
    public function muestra_mensaje_generico_y_no_avanza_si_falla_base_de_datos(): void
    {
        // Arrange
        $this->conexion->exec('DROP TABLE usuario');
        $_POST = ['correo' => 'ana@gmail.com'];

        // Act
        ob_start();
        (new AuthController())->solicitarRestablecimiento();
        $html = ob_get_clean();

        // Assert
        self::assertStringContainsString(
            'No pudimos procesar la solicitud. Intenta de nuevo en unos minutos.',
            $html
        );
        self::assertStringContainsString('value="ana@gmail.com"', $html);
        self::assertArrayNotHasKey('recuperacion_solicitud_valida', $_SESSION);
    }

    #[Test]
    public function limita_solicitudes_de_codigo_a_cinco_por_quince_minutos(): void
    {
        // Arrange
        $_SESSION['recuperacion_solicitudes'] = array_fill(0, 5, time() - 10);
        $_POST = ['correo' => 'ana@gmail.com'];

        // Act
        ob_start();
        (new AuthController())->solicitarRestablecimiento();
        $html = ob_get_clean();

        // Assert
        self::assertStringContainsString(
            'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.',
            $html
        );
        self::assertSame(5, count($_SESSION['recuperacion_solicitudes']));
        self::assertArrayNotHasKey('recuperacion_correo', $_SESSION);
        self::assertSame(0, (int) $this->conexion->query('SELECT COUNT(*) FROM usuario')->fetchColumn());
    }

    #[Test]
    public function regresa_al_formulario_si_no_hay_solicitud_valida_para_pantalla_codigo(): void
    {
        // Arrange
        $_SERVER['REQUEST_METHOD'] = 'GET';

        // Act
        ob_start();
        (new AuthController())->mostrarRestablecer();
        $html = ob_get_clean();

        // Assert
        self::assertSame('', $html);
        self::assertArrayNotHasKey('recuperacion_correo', $_SESSION);
    }

    #[Test]
    public function muestra_mensaje_neutral_para_codigo_incorrecto_sin_revelar_cuenta(): void
    {
        // Arrange
        $_SESSION['recuperacion_correo'] = 'ana@gmail.com';
        $_SESSION['recuperacion_solicitud_valida'] = true;
        $_POST = ['codigo' => '123456'];
        // Act
        (new AuthController())->verificarCodigoRecuperacion();
        $mensajeCorreoInexistente = $_SESSION['recuperacion_error_codigo'];

        Usuario::crear([
            'nombre' => 'Ana',
            'correo' => 'ana@gmail.com',
            'contrasena' => password_hash('Secreto123', PASSWORD_DEFAULT),
            'rol' => 'comprador',
        ]);
        $codigoCorrecto = Usuario::generarCodigoRestablecimiento('ana@gmail.com');
        $_POST = ['codigo' => $codigoCorrecto === '123456' ? '123455' : '123456'];
        $_SESSION['recuperacion_intentos'] = 0;
        // Act
        (new AuthController())->verificarCodigoRecuperacion();

        // Assert
        self::assertSame('Código incorrecto o vencido', $mensajeCorreoInexistente);
        self::assertSame($mensajeCorreoInexistente, $_SESSION['recuperacion_error_codigo']);
    }

    #[Test]
    public function no_consume_intentos_al_acceder_por_get_al_verificador(): void
    {
        // Arrange
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SESSION['recuperacion_correo'] = 'ana@gmail.com';
        $_SESSION['recuperacion_solicitud_valida'] = true;
        $_SESSION['recuperacion_intentos'] = 0;
        $_POST = ['codigo' => '123456'];

        // Act
        (new AuthController())->verificarCodigoRecuperacion();

        // Assert
        self::assertSame(0, $_SESSION['recuperacion_intentos']);
    }

    #[Test]
    public function acepta_contrasena_con_letra_y_numero_de_ocho_caracteres(): void
    {
        // Arrange
        // Act
        // Assert
        self::assertSame('', validarContrasenaSegura('Abcdefg1'));
    }

    #[Test]
    public function rechaza_contrasenas_cortas_o_sin_letra_o_numero(): void
    {
        // Arrange
        $mensajeEsperado = 'La contraseña debe tener al menos 8 caracteres, una letra y un número.';

        // Act
        // Assert
        self::assertSame($mensajeEsperado, validarContrasenaSegura('Abc1234'));
        self::assertSame($mensajeEsperado, validarContrasenaSegura('12345678'));
        self::assertSame($mensajeEsperado, validarContrasenaSegura('abcdefgh'));
    }
}
