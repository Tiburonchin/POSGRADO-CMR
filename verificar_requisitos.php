<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificación de Requisitos - WhatsApp CRM</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            min-height: 100vh;
            padding: 40px 20px;
            color: #fff;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
        }
        h1 {
            text-align: center;
            margin-bottom: 10px;
            font-size: 2.5rem;
            background: linear-gradient(90deg, #00d9ff, #00ff88);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        .subtitle {
            text-align: center;
            color: #888;
            margin-bottom: 40px;
        }
        .card {
            background: rgba(255,255,255,0.05);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
        }
        .card h2 {
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.3rem;
        }
        .check-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: rgba(0,0,0,0.2);
            border-radius: 10px;
            margin-bottom: 10px;
            transition: transform 0.2s;
        }
        .check-item:hover {
            transform: translateX(5px);
        }
        .check-item .label {
            font-weight: 500;
        }
        .check-item .detail {
            font-size: 0.85rem;
            color: #888;
            margin-top: 5px;
        }
        .status {
            padding: 6px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        .status.ok {
            background: linear-gradient(90deg, #00c853, #00e676);
            color: #000;
        }
        .status.error {
            background: linear-gradient(90deg, #ff1744, #ff5252);
            color: #fff;
        }
        .status.warning {
            background: linear-gradient(90deg, #ff9100, #ffab40);
            color: #000;
        }
        .summary {
            text-align: center;
            padding: 30px;
            border-radius: 16px;
            margin-top: 30px;
        }
        .summary.success {
            background: linear-gradient(135deg, rgba(0,200,83,0.2), rgba(0,230,118,0.1));
            border: 2px solid #00c853;
        }
        .summary.fail {
            background: linear-gradient(135deg, rgba(255,23,68,0.2), rgba(255,82,82,0.1));
            border: 2px solid #ff1744;
        }
        .summary h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
        }
        .icon {
            font-size: 1.2rem;
        }
        .version-info {
            color: #00d9ff;
            font-family: monospace;
        }
        .section-icon {
            width: 30px;
            height: 30px;
            background: linear-gradient(90deg, #00d9ff, #00ff88);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #000;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Verificación de Requisitos</h1>
        <p class="subtitle">WhatsApp CRM - Plataforma A</p>

        <?php
        $errors = 0;
        $warnings = 0;
        
        function checkStatus($condition, $okText = 'OK', $errorText = 'NO INSTALADO') {
            global $errors;
            if ($condition) {
                return ['status' => 'ok', 'text' => $okText];
            } else {
                $errors++;
                return ['status' => 'error', 'text' => $errorText];
            }
        }
        
        function checkWarning($condition, $okText = 'OK', $warningText = 'ADVERTENCIA') {
            global $warnings;
            if ($condition) {
                return ['status' => 'ok', 'text' => $okText];
            } else {
                $warnings++;
                return ['status' => 'warning', 'text' => $warningText];
            }
        }
        
        // ============ PHP ============
        $phpVersion = phpversion();
        $phpCheck = version_compare($phpVersion, '8.0.0', '>=');
        ?>

        <!-- PHP Section -->
        <div class="card">
            <h2><div class="section-icon">P</div> PHP</h2>
            
            <div class="check-item">
                <div>
                    <div class="label">Versión de PHP</div>
                    <div class="detail">Requerido: 8.0+ | Instalado: <span class="version-info"><?= $phpVersion ?></span></div>
                </div>
                <?php $s = checkStatus($phpCheck); ?>
                <span class="status <?= $s['status'] ?>"><?= $s['text'] ?></span>
            </div>

            <?php
            $extensions = [
                'sqlite3' => 'Base de datos SQLite',
                'curl' => 'Peticiones HTTP',
                'json' => 'Procesamiento JSON',
                'mbstring' => 'Soporte de cadenas multibyte',
                'pdo' => 'PDO Database',
                'pdo_sqlite' => 'PDO SQLite Driver'
            ];
            
            foreach ($extensions as $ext => $desc):
                $loaded = extension_loaded($ext);
                $s = checkStatus($loaded);
            ?>
            <div class="check-item">
                <div>
                    <div class="label">Extensión: <?= $ext ?></div>
                    <div class="detail"><?= $desc ?></div>
                </div>
                <span class="status <?= $s['status'] ?>"><?= $s['text'] ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Node.js Section -->
        <div class="card">
            <h2><div class="section-icon">N</div> Node.js</h2>
            
            <?php
            $nodeVersion = shell_exec('node -v 2>&1');
            $nodeInstalled = $nodeVersion && strpos($nodeVersion, 'v') === 0;
            $nodeClean = $nodeInstalled ? trim($nodeVersion) : 'No encontrado';
            
            // Verificar si es versión 18+
            $nodeOk = false;
            if ($nodeInstalled) {
                preg_match('/v(\d+)/', $nodeVersion, $matches);
                $nodeMajor = isset($matches[1]) ? (int)$matches[1] : 0;
                $nodeOk = $nodeMajor >= 18;
            }
            $s = checkStatus($nodeOk);
            ?>
            <div class="check-item">
                <div>
                    <div class="label">Versión de Node.js</div>
                    <div class="detail">Requerido: 18+ | Instalado: <span class="version-info"><?= $nodeClean ?></span></div>
                </div>
                <span class="status <?= $s['status'] ?>"><?= $s['text'] ?></span>
            </div>

            <?php
            $npmVersion = shell_exec('npm -v 2>&1');
            $npmInstalled = $npmVersion && preg_match('/^\d+\.\d+/', $npmVersion);
            $npmClean = $npmInstalled ? trim($npmVersion) : 'No encontrado';
            $s = checkStatus($npmInstalled);
            ?>
            <div class="check-item">
                <div>
                    <div class="label">NPM (Node Package Manager)</div>
                    <div class="detail">Versión: <span class="version-info"><?= $npmClean ?></span></div>
                </div>
                <span class="status <?= $s['status'] ?>"><?= $s['text'] ?></span>
            </div>

            <?php
            $pm2Version = shell_exec('pm2 -v 2>&1');
            $pm2Installed = $pm2Version && preg_match('/^\d+\.\d+/', $pm2Version);
            $pm2Clean = $pm2Installed ? trim($pm2Version) : 'No encontrado';
            $s = checkWarning($pm2Installed, 'OK', 'OPCIONAL');
            ?>
            <div class="check-item">
                <div>
                    <div class="label">PM2 (Process Manager)</div>
                    <div class="detail">Recomendado para producción | Versión: <span class="version-info"><?= $pm2Clean ?></span></div>
                </div>
                <span class="status <?= $s['status'] ?>"><?= $s['text'] ?></span>
            </div>
        </div>

        <!-- Composer Section -->
        <div class="card">
            <h2><div class="section-icon">C</div> Composer</h2>
            
            <?php
            $composerVersion = shell_exec('composer -V 2>&1');
            $composerInstalled = $composerVersion && strpos($composerVersion, 'Composer') !== false;
            preg_match('/\d+\.\d+\.\d+/', $composerVersion, $compMatches);
            $composerClean = $composerInstalled && isset($compMatches[0]) ? $compMatches[0] : 'No encontrado';
            $s = checkStatus($composerInstalled);
            ?>
            <div class="check-item">
                <div>
                    <div class="label">Composer</div>
                    <div class="detail">Gestor de dependencias PHP | Versión: <span class="version-info"><?= $composerClean ?></span></div>
                </div>
                <span class="status <?= $s['status'] ?>"><?= $s['text'] ?></span>
            </div>

            <?php
            $vendorExists = is_dir(__DIR__ . '/vendor');
            $s = checkStatus($vendorExists, 'INSTALADO', 'EJECUTAR composer install');
            ?>
            <div class="check-item">
                <div>
                    <div class="label">Dependencias PHP (vendor/)</div>
                    <div class="detail">Ejecutar: <code>composer install</code></div>
                </div>
                <span class="status <?= $s['status'] ?>"><?= $s['text'] ?></span>
            </div>
        </div>

        <!-- Directories Section -->
        <div class="card">
            <h2><div class="section-icon">D</div> Directorios y Permisos</h2>
            
            <?php
            $directories = [
                'data' => 'Base de datos de usuarios',
                'src/whatsapp-bridge' => 'Servidor WhatsApp',
                'src/whatsapp-bridge/data' => 'Datos de sesiones WhatsApp',
                'config' => 'Configuración'
            ];
            
            foreach ($directories as $dir => $desc):
                $path = __DIR__ . '/' . $dir;
                $exists = is_dir($path);
                $writable = $exists && is_writable($path);
                
                if (!$exists) {
                    $s = checkStatus(false, '', 'NO EXISTE');
                } elseif (!$writable) {
                    $s = checkWarning(false, '', 'SIN PERMISOS');
                } else {
                    $s = checkStatus(true, 'OK');
                }
            ?>
            <div class="check-item">
                <div>
                    <div class="label"><?= $dir ?>/</div>
                    <div class="detail"><?= $desc ?></div>
                </div>
                <span class="status <?= $s['status'] ?>"><?= $s['text'] ?></span>
            </div>
            <?php endforeach; ?>

            <?php
            $nodeDeps = is_dir(__DIR__ . '/src/whatsapp-bridge/node_modules');
            $s = checkStatus($nodeDeps, 'INSTALADO', 'EJECUTAR npm install');
            ?>
            <div class="check-item">
                <div>
                    <div class="label">Dependencias Node.js (node_modules/)</div>
                    <div class="detail">Ejecutar: <code>cd src/whatsapp-bridge && npm install</code></div>
                </div>
                <span class="status <?= $s['status'] ?>"><?= $s['text'] ?></span>
            </div>
        </div>

        <!-- Database Section -->
        <div class="card">
            <h2><div class="section-icon">B</div> Base de Datos</h2>
            
            <?php
            $dbPath = __DIR__ . '/data/users.db';
            $dbExists = file_exists($dbPath);
            $s = checkStatus($dbExists, 'EXISTE', 'NO ENCONTRADA');
            ?>
            <div class="check-item">
                <div>
                    <div class="label">Base de datos SQLite</div>
                    <div class="detail">Ubicación: data/users.db</div>
                </div>
                <span class="status <?= $s['status'] ?>"><?= $s['text'] ?></span>
            </div>

            <?php if ($dbExists): 
                try {
                    $db = new PDO("sqlite:$dbPath");
                    $result = $db->query("SELECT COUNT(*) as count FROM users");
                    $row = $result->fetch(PDO::FETCH_ASSOC);
                    $userCount = $row['count'];
                    $s = checkStatus(true, $userCount . ' usuarios');
                } catch (Exception $e) {
                    $s = checkStatus(false, '', 'ERROR: ' . $e->getMessage());
                }
            ?>
            <div class="check-item">
                <div>
                    <div class="label">Tabla de usuarios</div>
                    <div class="detail">Usuarios registrados en el sistema</div>
                </div>
                <span class="status <?= $s['status'] ?>"><?= $s['text'] ?></span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Server Info -->
        <div class="card">
            <h2><div class="section-icon">S</div> Información del Servidor</h2>
            
            <div class="check-item">
                <div>
                    <div class="label">Sistema Operativo</div>
                    <div class="detail"><?= PHP_OS ?></div>
                </div>
                <span class="status ok">INFO</span>
            </div>
            
            <div class="check-item">
                <div>
                    <div class="label">Servidor Web</div>
                    <div class="detail"><?= $_SERVER['SERVER_SOFTWARE'] ?? 'No disponible' ?></div>
                </div>
                <span class="status ok">INFO</span>
            </div>
            
            <div class="check-item">
                <div>
                    <div class="label">Directorio del Proyecto</div>
                    <div class="detail" style="word-break: break-all;"><?= __DIR__ ?></div>
                </div>
                <span class="status ok">INFO</span>
            </div>
        </div>

        <!-- Summary -->
        <?php if ($errors === 0): ?>
        <div class="summary success">
            <h3>✅ ¡Todo listo!</h3>
            <p>Tu servidor cumple con todos los requisitos. Puedes proceder con el despliegue.</p>
            <?php if ($warnings > 0): ?>
            <p style="color: #ffab40; margin-top: 10px;">⚠️ Hay <?= $warnings ?> advertencia(s) que puedes revisar.</p>
            <?php endif; ?>
        </div>
        <?php else: ?>
        <div class="summary fail">
            <h3>❌ Se encontraron <?= $errors ?> problema(s)</h3>
            <p>Por favor instala los componentes faltantes antes de continuar.</p>
        </div>
        <?php endif; ?>

        <p style="text-align: center; margin-top: 30px; color: #666;">
            📅 Verificación realizada: <?= date('Y-m-d H:i:s') ?>
        </p>
    </div>
</body>
</html>
