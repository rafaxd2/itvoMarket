<?php

declare(strict_types=1);

require_once __DIR__ . '/../controllers/AuthController.php';

AuthController::requerirSesion();

$rolUsuario = strtolower((string) ($_SESSION['usuario_rol'] ?? ($_GET['rol'] ?? 'comprador')));
$rolSolicitado = strtolower((string) ($_GET['rol'] ?? $rolUsuario));

if ($rolSolicitado === 'vendedor' && $rolUsuario !== 'vendedor') {
    header('Location: panel.php?rol=comprador');
    exit;
}
if ($rolUsuario === 'comprador') {
    header('Location: index.php?accion=catalogo');
    exit;
}
$mensajeAcceso = ($_GET['mensaje'] ?? '') === 'solo_vendedores'
    ? 'Esta sección es solo para vendedores. Cambia tu rol a Vendedor para acceder.'
    : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ITVOmarket | Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/itvomarket.css">
    <link rel="stylesheet" href="assets/css/clay.css">
    <link rel="stylesheet" href="assets/css/inicio-vendedor.css">
</head>
<body class="iv-seller-page bg-light">
    <?php include __DIR__ . '/../views/header.php'; ?>
    <main>
        <section class="iv-hero" aria-labelledby="titulo-bienvenida">
            <div class="iv-hero-overlay"></div>
            <div class="container iv-hero-content">
                <?php if ($mensajeAcceso !== ''): ?>
                    <div class="alert alert-warning iv-alert reveal" role="alert"><?= htmlspecialchars($mensajeAcceso, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
                <div class="iv-hero-grid">
                    <div class="iv-hero-copy reveal">
                        <span class="iv-hero-tag"><i class="bi bi-shop-window" aria-hidden="true"></i> Espacio de vendedores</span>
                        <h1 id="titulo-bienvenida">Bienvenido a ITVOmarket</h1>
                        <p class="iv-hero-lead">Has iniciado sesión como vendedor</p>
                        <div class="iv-hero-actions">
                            <a href="index.php?accion=logout" class="btn btn-primary iv-primary-button">Cerrar sesión</a>
                            <a href="index.php?accion=login" class="btn btn-outline-light iv-outline-button">Volver al login</a>
                        </div>
                    </div>
                    <div class="iv-hero-mascot reveal">
                        <img src="assets/img/inicio-vendedor/mascota-saludando.png"
                             alt="Mascota de ITVOmarket saludando"
                             width="640"
                             height="480"
                             loading="eager"
                             fetchpriority="high">
                    </div>
                </div>
            </div>
        </section>

        <section class="iv-section iv-actions-section" aria-labelledby="titulo-acciones">
            <div class="container">
                <header class="iv-section-heading reveal">
                    <span class="iv-section-kicker">Tu tienda dentro del campus</span>
                    <h2 id="titulo-acciones">¿Qué puedes hacer como vendedor?</h2>
                </header>
                <div class="iv-action-grid">
                    <article class="iv-action-card iv-action-card--orange reveal">
                        <div class="iv-action-card-top">
                            <span class="iv-action-icon" aria-hidden="true"><i class="bi bi-plus-circle-fill"></i></span>
                            <img class="iv-card-mascot iv-card-mascot--rocket"
                                 src="assets/img/inicio-vendedor/mascota-cohete.png"
                                 alt="Mascota cohete impulsando una publicación"
                                 width="239"
                                 height="260"
                                 loading="lazy">
                        </div>
                        <h3>Publicar producto</h3>
                        <p>Sube tus productos con foto, precio y categoría.</p>
                        <a class="iv-card-link" href="index.php?accion=publicar">Ir a publicar <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </article>

                    <article class="iv-action-card reveal">
                        <span class="iv-action-icon" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></span>
                        <h3>Mi ubicación</h3>
                        <p>Marca en el mapa dónde vendes dentro del campus.</p>
                        <a class="iv-card-link" href="index.php?accion=ubicacion">Abrir el mapa <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </article>

                    <article class="iv-action-card iv-action-card--green reveal">
                        <span class="iv-action-icon" aria-hidden="true"><i class="bi bi-toggle-on"></i></span>
                        <h3>Mi disponibilidad</h3>
                        <p>Activa o desactiva tu estado para que los compradores sepan si estás vendiendo. Tus publicaciones se conservan.</p>
                        <a class="iv-card-link" href="index.php?accion=disponibilidad">Actualizar estado <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </article>

                    <article class="iv-action-card reveal">
                        <span class="iv-action-icon" aria-hidden="true"><i class="bi bi-bag-check-fill"></i></span>
                        <h3>Mis productos</h3>
                        <p>Edita o elimina tus publicaciones.</p>
                        <a class="iv-card-link" href="index.php?accion=mis_productos">Ver publicaciones <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </article>
                </div>
            </div>
        </section>

        <section class="iv-section iv-rules-section" aria-labelledby="titulo-normas">
            <div class="container">
                <div class="iv-rules-layout reveal">
                    <div class="iv-rules-mascot">
                        <img src="assets/img/inicio-vendedor/mascota-brazos-cruzados.png"
                             alt="Mascota mostrando las normas con los brazos cruzados"
                             width="279"
                             height="279"
                             loading="lazy">
                    </div>
                    <div class="iv-rules-content">
                        <span class="iv-section-kicker">Vende de forma responsable</span>
                        <h2 id="titulo-normas">Normas para vender</h2>
                        <ul class="iv-rules-list">
                            <li>Publica solo productos reales que estés en condiciones de vender.</li>
                            <li>Usa fotos propias en formato JPG o PNG que muestren el producto.</li>
                            <li>Escribe un nombre y una descripción claros y verdaderos.</li>
                            <li>El precio debe ser un número positivo en MXN, de hasta 9999.99, con máximo dos decimales.</li>
                            <li>Mantén tu ubicación y tu disponibilidad actualizadas.</li>
                            <li>No publiques productos prohibidos por la institución ni ilegales.</li>
                            <li>Trata con respeto a los compradores. ITVOmarket es informativo: no se pagan ni se compran productos dentro de la plataforma, el trato lo haces directamente con el comprador.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <section class="iv-section iv-closing-section" aria-label="Agradecimiento">
            <div class="container">
                <div class="iv-closing-card reveal">
                    <img class="iv-closing-mascot"
                         src="assets/img/inicio-vendedor/mascota-corazones.png"
                         alt="Mascota de ITVOmarket agradeciendo con corazones"
                         width="203"
                         height="249"
                         loading="lazy">
                    <div>
                        <span class="iv-section-kicker">Gracias por formar parte</span>
                        <h2>Tu participación ayuda a la comunidad universitaria.</h2>
                        <p>Publica con confianza, mantén tu información al día y recibe a tus compradores con respeto.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <p class="footer-text">ITVOmarket es informativo: publicaciones y ubicación entre estudiantes. Sin compras ni pagos.</p>
    </footer>
    <script src="assets/js/inicio-vendedor.js" defer></script>
</body>
</html>
