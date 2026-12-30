<?php include ROOT_PATH . 'app/vistas/layout_privado_cabezera.php'; ?>
<html>
    <head>
    <link href="../../estilo/admin.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
    </head>
<body>

<a class="admin-editor-return" href="<?= BASE_URL ?>usuario/usuarioadmin.php">Volver al panel de usuario</a>

                                        <div class="admin-tabs">
                                            <div class="admin-tab active" data-tab="noticia">Noticia</div>
                                            <div class="admin-tab" data-tab="sub">Subnoticias</div>
                                            <div class="admin-tab" data-tab="com">Comentarios</div>
                                        </div>

        <div class="admin-container">
            <div class="tab-content active" id="tab-noticia">
            <h2>Seleccionar noticia</h2>
                                <?php
                                if(isset($_SESSION['mensaje'])){
                                    echo "<div class='mensaje-ok'>".escaparPortal($_SESSION['mensaje'])."</div>";
                                    unset($_SESSION['mensaje']);
                                }elseif(isset($_SESSION['mensaje_error'])){
                                        echo "<div class='mensaje-error'>".escaparPortal($_SESSION['mensaje_error'])."</div>";
                                        unset($_SESSION['mensaje_error']);
                                    }
                                ?>
                        <form method="GET">
                            <input type="hidden" name="categoria" value="<?= $categoria ?>">

                            <select name="noticia" onchange="this.form.submit()">
                                <option value="">-- Selecciona noticia --</option>

                                <?php foreach ($noticiasDisponibles as $n): ?>
                                    <option value="<?= $n['Idnoticia'] ?>"
                                        <?= $noticiaSeleccionada == $n['Idnoticia'] ? 'selected' : '' ?>>
                                        <?= escaparPortal($n['Titulo']) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </form>
                        <?php

                        if ($noticia):
                        ?>

                                        <h3>Modificar Noticia</h3>
                                                                        <div class="panel-estadisticas">

                                                                        <div class="stat-box">
                                                                        <span class="stat-icon">👁</span>
                                                                        <span class="stat-num"><?= $estadisticas['visitas'] ?></span>
                                                                        <span class="stat-label">Visitas</span>
                                                                        </div>

                                                                        <div class="stat-box">
                                                                        <span class="stat-icon">💬</span>
                                                                        <span class="stat-num"><?= $estadisticas['comentarios'] ?></span>
                                                                        <span class="stat-label">Comentarios</span>
                                                                        </div>

                                                                        <div class="stat-box">
                                                                        <span class="stat-icon">🧩</span>
                                                                        <span class="stat-num"><?= $estadisticas['subnoticias'] ?></span>
                                                                        <span class="stat-label">Subnoticias</span>
                                                                        </div>

                                                                        <div class="stat-box">
                                                                        <span class="stat-icon">❤️</span>
                                                                        <span class="stat-num"><?= $estadisticas['reacciones'] ?></span>
                                                                        <span class="stat-label">Reacciones</span>
                                                                        </div>

                                                                        </div>
                                                <form method="POST"
                                                    enctype="multipart/form-data">

                                                    <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                                    <input type="hidden" name="accion" value="actualizar_noticia">
                                                    <input type="hidden" name="idnoticia"
                                                    value="<?= $noticia['Idnoticia'] ?>">

                                                    <label>Título</label>
                                                    <input type="text" name="titulo"
                                                    value="<?= escaparPortal($noticia['Titulo']) ?>">

                                                    <!-- >>> Campos editoriales de la noticia -->
                                                    <label>Subtítulo</label>
                                                    <input name="subtitulo" maxlength="150" value="<?= escaparPortal($noticia['Descrititulo'] ?? '') ?>">
                                                    <label>Tipo de publicación</label>
                                                    <select name="tipo_contenido">
                                                        <?php foreach ([''=>'Sin clasificar','noticia'=>'Noticia','evaluacion'=>'Evaluación','retrospectiva'=>'Retrospectiva'] as $valor=>$etiqueta): ?>
                                                            <option value="<?= $valor ?>" <?= ($noticia['tipo_contenido'] ?? '') === $valor ? 'selected' : '' ?>><?= $etiqueta ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <label>Texto</label>
                                                    <textarea name="texto" required><?= escaparPortal($noticia['Texto']) ?></textarea>

                                                        <!-- >>> Normalizar y escapar la foto antes de presentar la vista previa. -->
                                                        <?php $urlFoto = urlMedioObra($foto['Foton'] ?? null); ?>
                                                        <?php if($urlFoto !== null): ?>
                                                        <img src="<?= escaparPortal($urlFoto) ?>" width="200" alt="Portada">
                                                        <?php else: ?>
                                                        <p>Esta noticia no tiene imagen principal.</p>
                                                        <?php endif; ?>

                                                        <br><br>

                                                        <label><?= $foto ? 'Cambiar imagen' : 'Añadir imagen' ?></label>
                                                        <input type="file" name="imagen">

                                                        <br><br>

                                                        <button type="submit">Guardar cambios</button>

                                                </form>
                                                            <form method="POST"
                                                                onsubmit="return confirm('¿Eliminar noticia completa?')">

                                                                <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                                    <input type="hidden" name="accion" value="eliminar_noticia">
                                                                <input type="hidden" name="idnoticia" value="<?= $noticia['Idnoticia'] ?>">

                                                                <button class="btn-eliminar">
                                                                    🗑 Eliminar noticia
                                                                </button>

                                                            </form>
                        <?php endif; ?>
                        ?>
                        <?php if ($noticiaSeleccionada > 0 && !$subnoticias): ?>
                            <p class="sin-sub">No hay subnoticias aún.</p>
                        <?php endif; ?>
        </div>
        <div class="tab-content" id="tab-sub">
            <h3>Subnoticias</h3>
            <!-- >>> Mensaje del guardado de orden y controles accesibles -->
            <p id="resultado-orden" role="status" aria-live="polite"></p>
            <div class="sub-grid" id="sortable-subnoticias">
                     <?php foreach ($subnoticias as $sub): ?>

                                  <form class="sub-box"
                                                        data-id="<?= $sub['Idsubnoticias'] ?>"
                                                        method="POST"
                                                        enctype="multipart/form-data">
                                    <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                                    <input type="hidden" name="accion" value="actualizar_sub">
                                    <input type="hidden" name="idsub" value="<?= $sub['Idsubnoticias'] ?>">

                                    <div class="orden-subnoticia">
                                        <button type="button" class="subir-sub" aria-label="Subir subnoticia">↑ Subir</button>
                                        <button type="button" class="bajar-sub" aria-label="Bajar subnoticia">↓ Bajar</button>
                                    </div>
                                    <label>Título</label>
                                    <input type="text" name="titulo_sub"
                                        value="<?= escaparPortal($sub['subtitulo'] ?? '') ?>">

                                    <label>Texto</label>
                                    <textarea name="texto_sub"><?= escaparPortal($sub['descripcion'] ?? '') ?></textarea>

                                    <label>Nuevo YouTube (ID o link)</label>
                                    <input type="text" name="youtube_sub">

                                    <!-- >>> Vista previa compartida de imagen, vídeo o YouTube -->
                                    <div class="preview-media">
                                        <?php renderMedia($sub['foto'] ?? null, $sub['subtitulo'] ?? ''); ?>
                                    </div>

                                    <label>O reemplazar el medio principal por una imagen o vídeo local</label>
                                    <input type="file" name="media_sub" accept=".jpg,.jpeg,.jfif,.png,.gif,.webp,.avif,.mp4,.webm,.ogg,.ogv">

                                    <button type="submit">Guardar subnoticia</button>

                                    <button type="submit"
                                            name="accion"
                                            value="eliminar_sub"
                                            formnovalidate
                                            onclick="return confirm('¿Eliminar subnoticia?')">
                                    Eliminar
                                    </button>

                                    </form>

                 <?php endforeach; ?>
            </div>

                 <h3>Agregar nueva subnoticia</h3>

                                            <form method="POST" enctype="multipart/form-data">

                                                <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                                    <input type="hidden" name="accion" value="crear_sub">
                                                <input type="hidden" name="idnoticia" value="<?= $noticiaSeleccionada ?>">

                                                <label>Título</label>
                                                <input type="text" name="titulo_sub" required>

                                                <label>Texto</label>
                                                <textarea name="texto_sub" required></textarea>

                                                <!-- >>> Alta de imágenes, vídeos locales y YouTube -->
                                                <label>Tipo</label>
                                                <div>
                                                    <label><input type="radio" name="tipo_sub" value="imagen" required> Imagen</label>
                                                    <label><input type="radio" name="tipo_sub" value="youtube"> YouTube</label>
                                                    <label><input type="radio" name="tipo_sub" value="video"> Vídeo local</label>
                                                </div>

                                                <label>Archivo de imagen o vídeo</label>
                                                <input type="file" name="media_sub" accept=".jpg,.jpeg,.jfif,.png,.gif,.webp,.avif,.mp4,.webm,.ogg,.ogv">

                                                <label>YouTube (ID o enlace)</label>
                                                <input type="text" name="youtube_sub">

                                                <button type="submit">Agregar subnoticia</button>

                                            </form>
       </div>
       <div class="tab-content" id="tab-com">
                                        <h3>Comentarios</h3>

                                        <?php foreach ($comentarios as $com): ?>

                                        <div style="border:1px solid #ccc;padding:10px;margin:10px 0;">

                                        <strong><?= escaparPortal($com['nombre'] ?? '') ?></strong>
                                        <p><?= nl2br(escaparPortal($com['comentario'] ?? '')) ?></p>

                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                                    <input type="hidden" name="accion" value="eliminar_completo">
                                            <input type="hidden" name="idcom" value="<?= $com['id'] ?>">
                                            <button onclick="return confirm('¿Eliminar comentario y todas sus respuestas?')">
                                                Eliminar comentario completo
                                            </button>
                                        </form>

                                        <?php foreach ($com['respuestas'] as $resp): ?>
                                                <div style="margin-left:40px;border-left:3px solid #ddd;padding-left:10px;">

                                                    <strong><?= escaparPortal($resp['nombre'] ?? '') ?></strong>
                                                    <p><?= nl2br(escaparPortal($resp['comentario'] ?? '')) ?></p>

                                                    <form method="POST" style="display:inline;">
                                                        <input type="hidden" name="csrf" value="<?= tokenPortal() ?>">
                                                    <input type="hidden" name="accion" value="eliminar_respuesta">
                                                        <input type="hidden" name="idcom" value="<?= $resp['id'] ?>">
                                                        <button onclick="return confirm('¿Eliminar esta respuesta?')">
                                                            Eliminar respuesta
                                                        </button>
                                                    </form>

                                                </div>
                                        <?php endforeach; ?>
                                        </div>

                                        <?php endforeach; ?>
            </div>


                       <?php

                        include ROOT_PATH . 'app/vistas/layout_privado_pie.php';
                        ?>
            </div>
        </body>
                            <script>

                            window.APP = {
                                baseUrl: "<?= BASE_URL ?>",
                                usuario: <?= json_encode($_SESSION['id'] ?? null) ?>,
                                noticia: <?= json_encode($noticiaSeleccionada ?? null) ?>,
                                categoria: <?= json_encode($categoria ?? null) ?>,
                                csrf: <?= json_encode(tokenPortal()) ?>
                            };

                            <?php
                            require_once ROOT_PATH.'js/modificar.js';
                            ?>
                            </script>
    </html>
