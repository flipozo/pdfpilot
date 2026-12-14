<?php

use App\Services\ReleaseUpdater;

header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; script-src 'self' 'unsafe-inline'; style-src 'unsafe-inline'; connect-src 'self'; frame-ancestors 'none'; form-action 'none'");
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    ini_set('display_errors', '0');
    header('Content-Type: application/json');
    $secret = $_SERVER['HTTP_X_UPDATE_KEY'] ?? '';
    if (strlen($secret) < 32 || strlen($secret) > 128) {
        http_response_code(403);
        echo '{"message":"A recovery key is required."}';
        exit;
    }
    try {
        $root = dirname(__DIR__);
        require $root.'/app/Services/ReleaseUpdater.php';
        $updater = new ReleaseUpdater($root);
        $result = $updater->execute($secret, (string) ($_POST['action'] ?? 'status'));
        echo json_encode($result, JSON_THROW_ON_ERROR);
    } catch (Throwable $error) {
        http_response_code(422);
        echo json_encode(['message' => get_class($error) === RuntimeException::class ? $error->getMessage() : 'Recovery failed. Check the PHP error log.']);
    }
    exit;
}
?>
<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PDFPilot recovery</title>
<style>
body{font:16px/1.55 system-ui;background:#f5f5fa;color:#232334;margin:8vh auto;padding:1rem;max-width:42rem}
main{background:white;padding:2rem;border-radius:12px;border:1px solid #dedee8}
button,input{font:inherit;padding:.6rem .9rem;border:1px solid #ccc;border-radius:7px;margin:.25rem 0;background:white}
button{cursor:pointer}input{width:100%;box-sizing:border-box}button:first-child{background:#263a84;color:white}
output{display:block;margin:1rem 0;color:#263a84;font-weight:600}code{overflow-wrap:anywhere}
</style>
<main>
<h1>PDFPilot recovery</h1>
<p>Use HTTPS. In your hosting file manager, create <code>storage/framework/pdfpilot-recovery.key</code> outside the public directory. Put a new random 64-character hex key inside. It expires after one hour. Delete the key file when finished.</p>
<label>Recovery key<input type="password" id="secret" autocomplete="off"></label>
<p>To install an update manually, place the official update ZIP at <code>storage/framework/update.zip</code>. Back up the site first.</p>
<div id="actions">
<button data-action="status">Check status</button>
<button data-action="step">Resume</button>
<button data-action="start">Install staged ZIP</button>
<button data-action="rollback">Cancel or restore files</button>
</div>
<p>File restoration is available before migrations begin. Once database changes start, resume the update or restore a matching database and file backup through your host.</p>
<details><summary>Repair an interrupted legacy update</summary>
<p>Back up the database before migrating. Leave maintenance mode only after checking the installation.</p>
<button data-action="clear">Clear configuration and route caches</button>
<button data-action="migrate">Run and verify migrations</button>
<button data-action="up">Exit file maintenance mode</button>
</details>
<output role="status">Ready</output>
</main>
<script>
const output = document.querySelector('output');
const buttons = document.querySelectorAll('button');
for (const button of buttons) {
    button.onclick = async () => {
        let action = button.dataset.action;
        if (action !== 'status' && !confirm(button.textContent + '?')) return;
        buttons.forEach(b => b.disabled = true);
        try {
            do {
                output.textContent = 'Running ' + action + '…';
                const response = await fetch('recovery.php', {
                    method: 'POST',
                    headers: {'X-Update-Key': document.querySelector('#secret').value.trim()},
                    body: new URLSearchParams({action})
                });
                const data = await response.json();
                if (!response.ok) throw Error(data.message);
                output.textContent = [data.version, data.phase, data.percent != null ? data.percent + '%' : '', data.error].filter(Boolean).join(' · ');
                if (action === 'status' || data.done) break;
                action = 'step';
            } while (true);
        } catch (error) {
            output.textContent = error.message;
        } finally {
            buttons.forEach(b => b.disabled = false);
        }
    };
}
</script>
</html>
