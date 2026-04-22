<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function usuario_autenticado(): bool
{
    return isset($_SESSION['id_usuario']);
}

function usuario_es_admin(): bool
{
    return !empty($_SESSION['is_admin']);
}

function redirigir(string $ruta): void
{
    header('Location: ' . $ruta);
    exit();
}

function requerir_admin(): void
{
    if (!usuario_autenticado()) {
        redirigir('login.html?redirect=admin.php&mensaje=' . urlencode('Inicia sesion con tu correo administrador para entrar al panel.'));
    }

    if (!usuario_es_admin()) {
        redirigir('index.html?mensaje=' . urlencode('Tu cuenta no tiene permiso para entrar al panel admin.'));
    }
}