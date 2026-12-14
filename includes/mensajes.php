<?php
/*
 * PRÁCTICA 9 - Consultas y listado de mensajes (tabla Mensajes).
 * Lo usan mis-mensajes.php (enviados y recibidos por el usuario) y mensajes-anuncio.php
 * (mensajes recibidos en un anuncio).
 */
require_once __DIR__ . '/funciones.php';

const SQL_MENSAJES = '
    SELECT m.IdMensaje, tm.NomTMensaje, m.Texto, m.FRegistro, m.Anuncio, a.Titulo,
           uo.IdUsuario AS IdOrigen, uo.NomUsuario AS NomOrigen,
           ud.IdUsuario AS IdDestino, ud.NomUsuario AS NomDestino
      FROM Mensajes m
      JOIN TiposMensajes tm ON tm.IdTMensaje = m.TMensaje
      JOIN Anuncios      a  ON a.IdAnuncio   = m.Anuncio
      JOIN Usuarios      uo ON uo.IdUsuario  = m.UsuOrigen
      JOIN Usuarios      ud ON ud.IdUsuario  = m.UsuDestino';

function mensajesEnviados(int $idUsuario): array
{
    return consultar(SQL_MENSAJES . ' WHERE m.UsuOrigen = ? ORDER BY m.FRegistro DESC', 'i', [$idUsuario]);
}

function mensajesRecibidos(int $idUsuario): array
{
    return consultar(SQL_MENSAJES . ' WHERE m.UsuDestino = ? ORDER BY m.FRegistro DESC', 'i', [$idUsuario]);
}

function mensajesDeAnuncio(int $idAnuncio): array
{
    return consultar(SQL_MENSAJES . ' WHERE m.Anuncio = ? ORDER BY m.FRegistro DESC', 'i', [$idAnuncio]);
}

/**
 * Tabla de mensajes.
 *   $columnaUsuario  'origen' (quién lo envía) o 'destino' (a quién se envía).
 *   $conAnuncio      false si todos los mensajes son del mismo anuncio (no hace falta la columna).
 */
function tablaMensajes(array $mensajes, string $titulo, string $columnaUsuario, bool $conAnuncio = true): void
{
    $cabeceraUsuario = $columnaUsuario === 'origen' ? 'Enviado por' : 'Enviado a';
    ?>
    <table>
        <caption><?= e($titulo) ?> (<?= count($mensajes) ?>)</caption>
        <?php if (!$mensajes): ?>
            <tr>
                <td>No hay ningún mensaje.</td>
            </tr>
        <?php else: ?>
            <thead>
                <tr>
                    <th scope="col">Tipo</th>
                    <th scope="col">Texto</th>
                    <?php if ($conAnuncio): ?>
                        <th scope="col">Anuncio</th><?php endif; ?>
                    <th scope="col">Fecha</th>
                    <th scope="col"><?= $cabeceraUsuario ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mensajes as $m):
                    $idOtro = $columnaUsuario === 'origen' ? $m['IdOrigen'] : $m['IdDestino'];
                    $nomOtro = $columnaUsuario === 'origen' ? $m['NomOrigen'] : $m['NomDestino']; ?>
                    <tr>
                        <td><?= e($m['NomTMensaje']) ?></td>
                        <td><?= nl2br(e($m['Texto'])) ?></td>
                        <?php if ($conAnuncio): ?>
                            <td><a href="detalle-anuncio.php?id=<?= (int) $m['Anuncio'] ?>"><?= e($m['Titulo']) ?></a></td>
                        <?php endif; ?>
                        <td><time
                                datetime="<?= e(str_replace(' ', 'T', $m['FRegistro'])) ?>"><?= e(formatearFechaHora($m['FRegistro'])) ?></time>
                        </td>
                        <td><a href="perfil-usuario.php?id=<?= (int) $idOtro ?>"><?= e($nomOtro) ?></a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        <?php endif; ?>
    </table>
    <?php
}
