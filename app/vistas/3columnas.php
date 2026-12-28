<?php
// >>> Titulares e imágenes seguros en la noticia principal y en las tarjetas.
if (mysqli_num_rows($result) >= 1):
    $row = mysqli_fetch_array($result);
    $id = (int) $row['Idnoticia'];
    $res_f = mysqli_query($conn, "SELECT * FROM FotosP WHERE Idnoticia=$id ORDER BY IdFoto LIMIT 1");
    $foto = mysqli_fetch_array($res_f);
    $url = urlMedioObra($foto['Foton'] ?? null);
    $id_e = urlencode(base64_encode((string) $id));
?>
    <div class="noticia-principal-v2">
        <a href="mostrarnoticia.php?id=<?= $id_e ?>">
            <div class="caja-foto-grande">
                <?php if ($url !== null): ?>
                    <img src="<?= escaparPortal($url) ?>" alt="<?= escaparPortal($row['Titulo']) ?>" fetchpriority="high">
                <?php else: ?>
                    <span>Sin imagen</span>
                <?php endif; ?>
                <div class="texto-titular">
                    <h2><?= escaparPortal($row['Titulo']) ?></h2>
                </div>
            </div>
        </a>
    </div>
    <div class="grilla-noticias">
        <?php while ($row = mysqli_fetch_array($result)):
            $id = (int) $row['Idnoticia'];
            $res_f = mysqli_query($conn, "SELECT * FROM FotosP WHERE Idnoticia=$id ORDER BY IdFoto LIMIT 1");
            $foto = mysqli_fetch_array($res_f);
            $url = urlMedioObra($foto['Foton'] ?? null);
            $id_e = urlencode(base64_encode((string) $id));
        ?>
            <div class="tarjeta-noticia">
                <a href="mostrarnoticia.php?id=<?= $id_e ?>">
                    <div class="crop-foto">
                        <?php if ($url !== null): ?>
                            <img src="<?= escaparPortal($url) ?>" alt="<?= escaparPortal($row['Titulo']) ?>" loading="lazy">
                        <?php else: ?>
                            <span>Sin imagen</span>
                        <?php endif; ?>
                    </div>
                    <div class="tarjeta-info">
                        <h3><?= escaparPortal($row['Titulo']) ?></h3>
                    </div>
                </a>
            </div>
        <?php endwhile; ?>
    </div>
<?php endif;
