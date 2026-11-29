<?php
/**
 * Funciones para administrar los perfiles de personal.
 * Las entradas se validan y las consultas se ejecutan con sentencias preparadas.
 */

if (!function_exists('limpiar')) {
    function limpiar($datos): string
    {
        if (is_array($datos) || is_object($datos)) {
            return '';
        }
        return trim((string)($datos ?? ''));
    }
}

if (!function_exists('mostrarNotificacion')) {
    function mostrarNotificacion(string $mensaje, string $tipo = 'warning', int $tiempo = 5000, bool $recargar = false): void
    {
        $mensajeJS = json_encode($mensaje, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
        $tipoJS = json_encode($tipo);
       /* $recargarJS = $recargar ? 'window.location.href = window.location.pathname + window.location.search + window.location.hash;' : '';*/
	   $recargarJS = $recargar
		? 'const url = new URL(window.location.href);
		   url.searchParams.delete("eq");
		   url.searchParams.delete("ok");
		   url.searchParams.delete("area");
		   url.searchParams.delete("sa");
		   url.searchParams.delete("tp");
		   window.location.href = url.toString();'
		: '';
        echo '<script>
        if (typeof Swal !== "undefined") {
            Swal.fire({
                toast: true,
                position: "center",
                icon: ' . $tipoJS . ',
                title: ' . $mensajeJS . ',
                showConfirmButton: false,
                timer: ' . $tiempo . ',
                timerProgressBar: true
            }).then(() => {' . $recargarJS . '});
        } else {
            alert(' . $mensajeJS . ');
            ' . $recargarJS . '
        }
        </script>';
    }
}

if (!function_exists('obtenerConexionPersonal')) {
    function obtenerConexionPersonal()
    {
        global $conn;
        require_once __DIR__ . '/../../includes/connect.php';
        if (!isset($conn) || !($conn instanceof mysqli)) {
            throw new RuntimeException('No fue posible establecer la conexión con la base de datos.');
        }
        return $conn;
    }
}
/**FUNCIONES PARA CREAR O ACTUALIZAR PERSONAL**/

if (!function_exists('insertar_ac')) {
    function insertar_ac(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            mostrarNotificacion('Solicitud no válida.');
            return;
        }

        // Datos del personal
        $campos = [
			'nombre' => mb_strtoupper(limpiar(
								($_POST['paterno'] ?? '') . ' ' .
								($_POST['materno'] ?? '') . ' ' .
								($_POST['name'] ?? '')
							), 'UTF-8'),
            'nombres' => limpiar($_POST['name'] ?? ''),
            'apellido_paterno' => limpiar($_POST['paterno'] ?? ''), 
            'apellido_materno' => limpiar($_POST['materno'] ?? ''),
            'correo' => limpiar($_POST['correo'] ?? ''),
            'extension' => limpiar($_POST['extension'] ?? ''),
            'telefono' => limpiar($_POST['telefono'] ?? ''),
            'grado_academico' => limpiar($_POST['grado'] ?? ''),
            'semblanza' => limpiar($_POST['semblanza'] ?? ''),
            'scholar' => limpiar($_POST['scholar'] ?? ''),
            'researchgate' => limpiar($_POST['researchgate'] ?? ''),
            'orcid' => limpiar($_POST['orcid'] ?? ''),
            'scopus' => limpiar($_POST['scopus'] ?? ''),
            'siia' => !empty($_POST['siia']) ? limpiar($_POST['siia']) : null,
            'id_categoria_personal' => (int)($_POST['categoria'] ?? 0),
            'id_nivel' => (int)($_POST['nivel'] ?? 0),
            'id_sub_nivel' => (int)($_POST['subnivel'] ?? 0),
            'cargo' => (int)($_POST['cargo'] ?? 0),
            'id_tipo_personal' => (int)($_POST['tipo_personal'] ?? 0)
        ];

        // Validaciones
        if (
            $campos['nombres'] === '' ||
            $campos['apellido_paterno'] === '' ||
            $campos['correo'] === ''
        ) {
            mostrarNotificacion('Nombre, apellido paterno y correo son obligatorios.');
            return;
        }

        if (!filter_var($campos['correo'], FILTER_VALIDATE_EMAIL)) {
            mostrarNotificacion('El correo electrónico no tiene un formato válido.');
            return;
        }

        if ($campos['id_tipo_personal'] !== 1) {
            mostrarNotificacion('Tipo de personal no válido.');
            return;
        }

        $conn = null;

        try {
            $conn = obtenerConexionPersonal();
            $conn->begin_transaction();

            // 1. Insertar datos personales
            $columnas = array_keys($campos);
            $marcadores = implode(', ', array_fill(0, count($columnas), '?'));

            $sql = 'INSERT INTO personal (`' .
                implode('`, `', $columnas) .
                '`) VALUES (' . $marcadores . ')';

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new RuntimeException($conn->error);
            }

            $valores = array_values($campos);
            $tipos = str_repeat('s', count($valores));

            $referencias = [];

            foreach ($valores as $indice => &$valor) {
                $referencias[$indice] = &$valor;
            }

            unset($valor);

            call_user_func_array(
                [$stmt, 'bind_param'],
                array_merge([$tipos], $referencias)
            );

            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }

            // Recuperar el ID del nuevo registro
            $id = $conn->insert_id;

            $stmt->close();

            // 2. Insertar departamento
            $dep = (int)($_POST['departamento'] ?? 0);

            if ($dep > 0) {
                $stmt = $conn->prepare(
                    'INSERT INTO investigador_departamento
                    (id_investigador, id_departamento)
                    VALUES (?, ?)'
                );

                $stmt->bind_param('ii', $id, $dep);

                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }

                $stmt->close();
            }

            // 3. Insertar grupo
            $grupo = (int)($_POST['grupo'] ?? 0);

            if ($grupo > 0) {
                $stmt = $conn->prepare(
                    'INSERT INTO investigador_grupo
                    (id_investigador, id_grupo)
                    VALUES (?, ?)'
                );

                $stmt->bind_param('ii', $id, $grupo);

                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }

                $stmt->close();
            }

            // 4. Insertar unidad de apoyo
            $unidad = (int)($_POST['unidades'] ?? 0);

            if ($unidad > 0) {
                $stmt = $conn->prepare(
                    'INSERT INTO personal_unidades
                    (id_personal, id_unidades)
                    VALUES (?, ?)'
                );

                $stmt->bind_param('ii', $id, $unidad);

                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }

                $stmt->close();
            }

            // 5. Confirmar transacción
            $conn->commit();

            mostrarNotificacion(
                'Personal académico registrado correctamente.',
                'success',
                1800,
                true
            );

        } catch (Throwable $e) {

            if ($conn instanceof mysqli) {
                $conn->rollback();
                error_log(
                    'Error al insertar personal académico: ' .
                    $e->getMessage()
                );
            }

            mostrarNotificacion(
                'No fue posible registrar al personal. Revisa el registro de errores.'
            );
        }
    }
}

if (!function_exists('insertar_ad')) {
    function insertar_ad(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            mostrarNotificacion('Solicitud no válida.');
            return;
        }

        // Datos del personal
        $campos = [
			'nombre' => mb_strtoupper(limpiar(
								($_POST['paterno'] ?? '') . ' ' .
								($_POST['materno'] ?? '') . ' ' .
								($_POST['name'] ?? '')
							), 'UTF-8'),
            'nombres' => limpiar($_POST['name'] ?? ''),
            'apellido_paterno' => limpiar($_POST['paterno'] ?? ''), 
            'apellido_materno' => limpiar($_POST['materno'] ?? ''),
            'correo' => limpiar($_POST['correo'] ?? ''),
            'extension' => limpiar($_POST['extension'] ?? ''),
            'telefono' => limpiar($_POST['telefono'] ?? ''),
            'grado_academico' => limpiar($_POST['grado'] ?? ''),
            'cargo' => (int)($_POST['cargo'] ?? 0),
            'id_tipo_personal' => (int)($_POST['tipo_personal'] ?? 0)
        ];

        // Validaciones
        if (
            $campos['nombres'] === '' ||
            $campos['apellido_paterno'] === '' ||
            $campos['correo'] === ''
        ) {
            mostrarNotificacion('Nombre, apellido paterno y correo son obligatorios.');
            return;
        }

        if (!filter_var($campos['correo'], FILTER_VALIDATE_EMAIL)) {
            mostrarNotificacion('El correo electrónico no tiene un formato válido.');
            return;
        }

        if ($campos['id_tipo_personal'] !== 2) {
            mostrarNotificacion('Tipo de personal no válido.');
            return;
        }

        $conn = null;

        try {
            $conn = obtenerConexionPersonal();
            $conn->begin_transaction();

            // 1. Insertar datos personales
            $columnas = array_keys($campos);
            $marcadores = implode(', ', array_fill(0, count($columnas), '?'));

            $sql = 'INSERT INTO personal (`' .
                implode('`, `', $columnas) .
                '`) VALUES (' . $marcadores . ')';

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new RuntimeException($conn->error);
            }

            $valores = array_values($campos);
            $tipos = str_repeat('s', count($valores));

            $referencias = [];

            foreach ($valores as $indice => &$valor) {
                $referencias[$indice] = &$valor;
            }

            unset($valor);

            call_user_func_array(
                [$stmt, 'bind_param'],
                array_merge([$tipos], $referencias)
            );

            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }

            // Recuperar el ID del nuevo registro
            $id = $conn->insert_id;

            $stmt->close();

    

         

            // 5. Confirmar transacción
            $conn->commit();

            mostrarNotificacion(
                'Personal académico registrado correctamente.',
                'success',
                1800,
                true
            );

        } catch (Throwable $e) {

            if ($conn instanceof mysqli) {
                $conn->rollback();
                error_log(
                    'Error al insertar personal académico: ' .
                    $e->getMessage()
                );
            }

            mostrarNotificacion(
                'No fue posible registrar al personal. Revisa el registro de errores.'
            );
        }
    }
}

if (!function_exists('insertar_ins')) {
    function insertar_ins(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            mostrarNotificacion('Solicitud no válida.');
            return;
        }

        // Datos del personal
        $campos = [
			'nombre' => mb_strtoupper(limpiar(
								($_POST['paterno'] ?? '') . ' ' .
								($_POST['materno'] ?? '') . ' ' .
								($_POST['name'] ?? '')
							), 'UTF-8'),
            'nombres' => limpiar($_POST['name'] ?? ''),
            'apellido_paterno' => limpiar($_POST['paterno'] ?? ''), 
            'apellido_materno' => limpiar($_POST['materno'] ?? ''),
            'correo' => limpiar($_POST['correo'] ?? ''),
            'extension' => limpiar($_POST['extension'] ?? ''),
            'telefono' => limpiar($_POST['telefono'] ?? ''),
            'grado_academico' => limpiar($_POST['grado'] ?? ''),
            'cargo' => (int)($_POST['cargo'] ?? 0),
            'id_tipo_personal' => (int)($_POST['tipo_personal'] ?? 0)
        ];

        // Validaciones
        if (
            $campos['nombres'] === '' ||
            $campos['apellido_paterno'] === '' ||
            $campos['correo'] === ''
        ) {
            mostrarNotificacion('Nombre, apellido paterno y correo son obligatorios.');
            return;
        }

        if (!filter_var($campos['correo'], FILTER_VALIDATE_EMAIL)) {
            mostrarNotificacion('El correo electrónico no tiene un formato válido.');
            return;
        }

        if ($campos['id_tipo_personal'] !== 3) {
            mostrarNotificacion('Tipo de personal no válido.');
            return;
        }

        $conn = null;

        try {
            $conn = obtenerConexionPersonal();
            $conn->begin_transaction();

            // 1. Insertar datos personales
            $columnas = array_keys($campos);
            $marcadores = implode(', ', array_fill(0, count($columnas), '?'));

            $sql = 'INSERT INTO personal (`' .
                implode('`, `', $columnas) .
                '`) VALUES (' . $marcadores . ')';

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new RuntimeException($conn->error);
            }

            $valores = array_values($campos);
            $tipos = str_repeat('s', count($valores));

            $referencias = [];

            foreach ($valores as $indice => &$valor) {
                $referencias[$indice] = &$valor;
            }

            unset($valor);

            call_user_func_array(
                [$stmt, 'bind_param'],
                array_merge([$tipos], $referencias)
            );

            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }

            // Recuperar el ID del nuevo registro
            $id = $conn->insert_id;

            $stmt->close();

            // 2. Insertar secretarias
            $dep = (int)($_POST['secretarias'] ?? 0);
			$rol = "responsable";

            if ($dep > 0) {
                $stmt = $conn->prepare(
                    'INSERT INTO personal_secretarias
                    (id_personal, id_secretarias,rol)
                    VALUES (?, ?, ?)'
                );

                $stmt->bind_param('iis', $id, $dep, $rol);

                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }

                $stmt->close();
            }


            // 4. Insertar unidad de apoyo
            $unidad = (int)($_POST['unidades'] ?? 0);
			$rolu = "responsable";
            if ($unidad > 0) {
                $stmt = $conn->prepare(
                    'INSERT INTO personal_unidades
                    (id_personal, id_unidades,rol)
                    VALUES (?, ?, ?)'
                );

                $stmt->bind_param('iis', $id, $unidad, $rolu);

                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }

                $stmt->close();
            }

            // 5. Confirmar transacción
            $conn->commit();

            mostrarNotificacion(
                'Personal académico registrado correctamente.',
                'success',
                1800,
                true
            );

        } catch (Throwable $e) {

            if ($conn instanceof mysqli) {
                $conn->rollback();
                error_log(
                    'Error al insertar personal académico: ' .
                    $e->getMessage()
                );
            }

            mostrarNotificacion(
                'No fue posible registrar al personal. Revisa el registro de errores.'
            );
        }
    }
}

if (!function_exists('actualizar')) {
    function actualizar(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            mostrarNotificacion('Solicitud no válida.');
            return;
        }

        $campos = [
            'nombres' => limpiar($_POST['name'] ?? ''),
            'apellido_paterno' => limpiar($_POST['paterno'] ?? ''),
            'apellido_materno' => limpiar($_POST['materno'] ?? ''),
            'correo' => limpiar($_POST['correo'] ?? ''),
            'extension' => limpiar($_POST['extension'] ?? ''),
            'telefono' => limpiar($_POST['telefono'] ?? ''),
            'grado_academico' => limpiar($_POST['grado'] ?? ''),
            'semblanza' => limpiar($_POST['semblanza'] ?? ''),
            'scholar' => limpiar($_POST['scholar'] ?? ''),
            'researchgate' => limpiar($_POST['researchgate'] ?? ''),
            'orcid' => limpiar($_POST['orcid'] ?? ''),
            'scopus' => limpiar($_POST['scopus'] ?? ''),
            'id_categoria_personal' => limpiar($_POST['categoria'] ?? ''),
            'id_nivel' => limpiar($_POST['nivel'] ?? ''),
            'id_sub_nivel' => limpiar($_POST['subnivel'] ?? ''),
            'cargo' => limpiar($_POST['cargo'] ?? '')
        ];

        if (isset($_POST['siia']) && !empty($_POST['siia'])) {
            $campos['siia'] = limpiar($_POST['siia']);
        } else {
			$campos['siia'] = NULL;
		}

        if ($campos['nombres'] === '' || $campos['apellido_paterno'] === '' || $campos['correo'] === '') {
            mostrarNotificacion('Nombre, apellido paterno y correo son obligatorios.');
            return;
        }

        if (!filter_var($campos['correo'], FILTER_VALIDATE_EMAIL)) {
            mostrarNotificacion('El correo electrónico no tiene un formato válido.');
            return;
        }

        $conn = null;
        try {
            $conn = obtenerConexionPersonal();
            $conn->begin_transaction();

            $asignaciones = [];
            foreach (array_keys($campos) as $campo) {
                $asignaciones[] = "`$campo` = ?";
            }
            $sql = 'UPDATE personal SET ' . implode(', ', $asignaciones) . ' WHERE id_personal = ?';
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new RuntimeException($conn->error);
            }

            $valores = array_values($campos);
            $tipos = str_repeat('s', count($valores)) . 'i';
            $valores[] = $id;
            $referencias = [];
            foreach ($valores as $indice => &$valor) {
                $referencias[$indice] = &$valor;
            }
            unset($valor);
            call_user_func_array([$stmt, 'bind_param'], array_merge([$tipos], $referencias));
            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }
            $stmt->close();

            // Actualiza o inserta la adscripción al departamento.
            if (isset($_POST['departamento']) && (int)$_POST['departamento'] > 0) {
                $dep = (int)$_POST['departamento'];
                $stmt = $conn->prepare('SELECT id FROM investigador_departamento WHERE id_investigador = ? LIMIT 1');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->store_result();
                $existe = $stmt->num_rows > 0;
                $stmt->close();

                if ($existe) {
                    $stmt = $conn->prepare('UPDATE investigador_departamento SET id_departamento = ? WHERE id_investigador = ?');
                    $stmt->bind_param('ii', $dep, $id);
                } else {
                    $stmt = $conn->prepare('INSERT INTO investigador_departamento (id_investigador, id_departamento) VALUES (?, ?)');
                    $stmt->bind_param('ii', $id, $dep);
                }
                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }
                $stmt->close();
            }

            // Actualiza o inserta el grupo.
            if (isset($_POST['grupo']) && (int)$_POST['grupo'] > 0) {
                $grupo = (int)$_POST['grupo'];
                $stmt = $conn->prepare('SELECT id FROM investigador_grupo WHERE id_investigador = ? LIMIT 1');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->store_result();
                $existe = $stmt->num_rows > 0;
                $stmt->close();

                if ($existe) {
                    $stmt = $conn->prepare('UPDATE investigador_grupo SET id_grupo = ? WHERE id_investigador = ?');
                    $stmt->bind_param('ii', $grupo, $id);
                } else {
                    $stmt = $conn->prepare('INSERT INTO investigador_grupo (id_investigador, id_grupo) VALUES (?, ?)');
                    $stmt->bind_param('ii', $id, $grupo);
                }
                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }
                $stmt->close();
            }

            // Actualiza o inserta la unidad de apoyo.
            if (isset($_POST['unidades']) && (int)$_POST['unidades'] > 0) {
                $unidad = (int)$_POST['unidades'];
                $stmt = $conn->prepare('SELECT id FROM personal_unidades WHERE id_personal = ? LIMIT 1');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->store_result();
                $existe = $stmt->num_rows > 0;
                $stmt->close();

                if ($existe) {
                    $stmt = $conn->prepare('UPDATE personal_unidades SET id_unidades = ? WHERE id_personal = ?');
                    $stmt->bind_param('ii', $unidad, $id);
                } else {
                    $stmt = $conn->prepare('INSERT INTO personal_unidades (id_personal, id_unidades) VALUES (?, ?)');
                    $stmt->bind_param('ii', $id, $unidad);
                }
                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }
                $stmt->close();
            }

            $conn->commit();
            mostrarNotificacion('Datos actualizados correctamente.', 'success', 1800, true);
        } catch (Throwable $e) {
            if ($conn instanceof mysqli) {
                $conn->rollback();
                error_log('Error al actualizar personal: ' . $e->getMessage());
            }
            mostrarNotificacion('No fue posible actualizar los datos. Revisa el registro de errores.');
        }
    }
}

if (!function_exists('actualizar_ad')) {
    function actualizar_ad(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            mostrarNotificacion('Solicitud no válida.');
            return;
        }

        $campos = [
            'nombres' => limpiar($_POST['name'] ?? ''),
            'apellido_paterno' => limpiar($_POST['paterno'] ?? ''),
            'apellido_materno' => limpiar($_POST['materno'] ?? ''),
            'nombre' => mb_strtoupper(limpiar(
								($_POST['paterno'] ?? '') . ' ' .
								($_POST['materno'] ?? '') . ' ' .
								($_POST['name'] ?? '')
							), 'UTF-8'),
            'correo' => limpiar($_POST['correo'] ?? ''),
            'extension' => limpiar($_POST['extension'] ?? ''),
            'telefono' => limpiar($_POST['telefono'] ?? ''),
            'grado_academico' => limpiar($_POST['grado'] ?? ''),
            'cargo' => limpiar($_POST['cargo'] ?? '')
        ];

   

        if ($campos['nombres'] === '' || $campos['apellido_paterno'] === '' || $campos['correo'] === '') {
            mostrarNotificacion('Nombre, apellido paterno y correo son obligatorios.');
            return;
        }

        if (!filter_var($campos['correo'], FILTER_VALIDATE_EMAIL)) {
            mostrarNotificacion('El correo electrónico no tiene un formato válido.');
            return;
        }

        $conn = null;
        try {
            $conn = obtenerConexionPersonal();
            $conn->begin_transaction();

            $asignaciones = [];
            foreach (array_keys($campos) as $campo) {
                $asignaciones[] = "`$campo` = ?";
            }
            $sql = 'UPDATE personal SET ' . implode(', ', $asignaciones) . ' WHERE id_personal = ?';
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new RuntimeException($conn->error);
            }

            $valores = array_values($campos);
            $tipos = str_repeat('s', count($valores)) . 'i';
            $valores[] = $id;
            $referencias = [];
            foreach ($valores as $indice => &$valor) {
                $referencias[$indice] = &$valor;
            }
            unset($valor);
            call_user_func_array([$stmt, 'bind_param'], array_merge([$tipos], $referencias));
            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }
            $stmt->close();


            $conn->commit();
            mostrarNotificacion('Datos actualizados correctamente.', 'success', 1800, true);
        } catch (Throwable $e) {
            if ($conn instanceof mysqli) {
                $conn->rollback();
                error_log('Error al actualizar personal: ' . $e->getMessage());
            }
            mostrarNotificacion('No fue posible actualizar los datos. Revisa el registro de errores.');
        }
    }
}

if (!function_exists('actualizar_inst')) {
    function actualizar_inst(): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            mostrarNotificacion('Solicitud no válida.');
            return;
        }

        $campos = [
            'nombres' => limpiar($_POST['name'] ?? ''),
            'apellido_paterno' => limpiar($_POST['paterno'] ?? ''),
            'apellido_materno' => limpiar($_POST['materno'] ?? ''),
            'nombre' => mb_strtoupper(limpiar(
								($_POST['paterno'] ?? '') . ' ' .
								($_POST['materno'] ?? '') . ' ' .
								($_POST['name'] ?? '')
							), 'UTF-8'),
            'correo' => limpiar($_POST['correo'] ?? ''),
            'extension' => limpiar($_POST['extension'] ?? ''),
            'telefono' => limpiar($_POST['telefono'] ?? ''),
            'semblanza' => limpiar($_POST['semblanza'] ?? ''),
            'grado_academico' => limpiar($_POST['grado'] ?? ''),
          
            'cargo' => limpiar($_POST['cargo'] ?? '')
        ];

   

        if ($campos['nombres'] === '' || $campos['apellido_paterno'] === '' || $campos['correo'] === '') {
            mostrarNotificacion('Nombre, apellido paterno y correo son obligatorios.');
            return;
        }

        if (!filter_var($campos['correo'], FILTER_VALIDATE_EMAIL)) {
            mostrarNotificacion('El correo electrónico no tiene un formato válido.');
            return;
        }

        $conn = null;
        try {
            $conn = obtenerConexionPersonal();
            $conn->begin_transaction();

            $asignaciones = [];
            foreach (array_keys($campos) as $campo) {
                $asignaciones[] = "`$campo` = ?";
            }
            $sql = 'UPDATE personal SET ' . implode(', ', $asignaciones) . ' WHERE id_personal = ?';
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new RuntimeException($conn->error);
            }

            $valores = array_values($campos);
            $tipos = str_repeat('s', count($valores)) . 'i';
            $valores[] = $id;
            $referencias = [];
            foreach ($valores as $indice => &$valor) {
                $referencias[$indice] = &$valor;
            }
            unset($valor);
            call_user_func_array([$stmt, 'bind_param'], array_merge([$tipos], $referencias));
            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }
            $stmt->close();

            // Actualiza o inserta la unidad de apoyo.
            if (isset($_POST['unidades']) && (int)$_POST['unidades'] > 0) {
                $unidad = (int)$_POST['unidades'];
                $stmt = $conn->prepare('SELECT id FROM personal_unidades WHERE id_personal = ? LIMIT 1');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->store_result();
                $existe = $stmt->num_rows > 0;
                $stmt->close();

                if ($existe) {
                    $stmt = $conn->prepare('UPDATE personal_unidades SET id_unidades = ? WHERE id_personal = ?');
                    $stmt->bind_param('ii', $unidad, $id);
                } else {
                    $stmt = $conn->prepare('INSERT INTO personal_unidades (id_personal, id_unidades) VALUES (?, ?)');
                    $stmt->bind_param('ii', $id, $unidad);
                }
                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }
                $stmt->close();
            }

            $conn->commit();
            mostrarNotificacion('Datos actualizados correctamente.', 'success', 1800, true);
        } catch (Throwable $e) {
            if ($conn instanceof mysqli) {
                $conn->rollback();
                error_log('Error al actualizar personal: ' . $e->getMessage());
            }
            mostrarNotificacion('No fue posible actualizar los datos. Revisa el registro de errores.');
        }
    }
}

/****FUNCIONES PARA ASIGNAR PERSONAL A LAS AREAS*/

if (!function_exists('agregar_personal_adscripcion')) {
    function agregar_personal_adscripcion(
        string $tipo,
        int $id_destino,
        array $personal,
        string $rol = 'integrante',
        int $tipo_personal = 0
    ): void {

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            mostrarNotificacion('Solicitud no válida.');
            return;
        }

        // Configuración de las relaciones permitidas
        $relaciones = [

            'secretaria' => [
                'tabla' => 'personal_secretarias',
                'campo_personal' => 'id_personal',
                'campo_destino' => 'id_secretarias',
                'campo_rol' => 'rol',
                'roles' => [
                    'responsable',
                    'integrante',
                    'colaborador',
                    'administrativo'
                ]
            ],

            'unidad' => [
                'tabla' => 'personal_unidades',
                'campo_personal' => 'id_personal',
                'campo_destino' => 'id_unidades',
                'campo_rol' => 'rol',
                'roles' => [
                    'responsable',
                    'integrante',
                    'administrativo'
                ]
            ],

            'grupo' => [
                'tabla' => 'investigador_grupo',
                'campo_personal' => 'id_investigador',
                'campo_destino' => 'id_grupo',
                'campo_rol' => 'rol',
                'roles' => [
                    'responsable',
                    'integrante',
                    'administrativo'
                ]
            ],

            'departamento' => [
                'tabla' => 'investigador_departamento',
                'campo_personal' => 'id_investigador',
                'campo_destino' => 'id_departamento',
                'campo_rol' => 'rol',
                'roles' => [
                    'responsable',
                    'integrante',
                    'administrativo'
                ]
            ],

            'direccion' => [
                'tabla' => 'personal_direccion',
                'campo_personal' => 'id_personal',
                'campo_destino' => 'id_organigrama',
                'campo_rol' => 'rol',
                'roles' => [
                    'responsable',
                    'integrante',
                    'colaborador',
                    'administrativo'
                ]
            ],

            'laboratorio' => [
                'tabla' => 'investigador_laboratorio',
                'campo_personal' => 'id_investigador',
                'campo_destino' => 'id_laboratorio',
                'campo_rol' => 'rol',
                'roles' => [
                    'responsable',
                    'integrante',
                    'colaborador'
                ]
            ]
        ];

        // Validar tipo de relación
        if (!isset($relaciones[$tipo])) {
            mostrarNotificacion('Tipo de adscripción no válido.');
            return;
        }

        if ($id_destino <= 0) {
            mostrarNotificacion('El destino de la adscripción no es válido.');
            return;
        }

        // Validar rol cuando la tabla lo utiliza
        $config = $relaciones[$tipo];

        if (
            $config['campo_rol'] !== null &&
            !in_array($rol, $config['roles'], true)
        ) {
            mostrarNotificacion('El rol seleccionado no es válido.');
            return;
        }

        // Limpiar identificadores
        $personal = array_unique(
            array_filter(
                array_map('intval', $personal),
                fn($id) => $id > 0
            )
        );

        if (empty($personal)) {
            mostrarNotificacion('Debes seleccionar al menos un integrante.');
            return;
        }

        $conn = null;

        try {

            $conn = obtenerConexionPersonal();
            $conn->begin_transaction();

            $tabla = $config['tabla'];
            $campoPersonal = $config['campo_personal'];
            $campoDestino = $config['campo_destino'];
            $campoRol = $config['campo_rol'];

            // Construir consulta según la relación
            if ($campoRol !== null) {

                $sql = "INSERT INTO `$tabla`
                        (`$campoPersonal`, `$campoDestino`, `$campoRol`)
                        SELECT ?, ?, ?
                        FROM personal p
                        WHERE p.id_personal = ?
                        AND (? = 0 OR p.id_tipo_personal = ?)
                        AND NOT EXISTS (
                            SELECT 1
                            FROM `$tabla` t
                            WHERE t.`$campoPersonal` = p.id_personal
                            AND t.`$campoDestino` = ?
                        )";

                $stmt = $conn->prepare($sql);

                if (!$stmt) {
                    throw new RuntimeException($conn->error);
                }

            } else {

                $sql = "INSERT INTO `$tabla`
                        (`$campoPersonal`, `$campoDestino`)
                        SELECT ?, ?
                        FROM personal p
                        WHERE p.id_personal = ?
                        AND (? = 0 OR p.id_tipo_personal = ?)
                        AND NOT EXISTS (
                            SELECT 1
                            FROM `$tabla` t
                            WHERE t.`$campoPersonal` = p.id_personal
                            AND t.`$campoDestino` = ?
                        )";

                $stmt = $conn->prepare($sql);

                if (!$stmt) {
                    throw new RuntimeException($conn->error);
                }
            }

            $agregados = 0;

            foreach ($personal as $id) {

                if ($campoRol !== null) {

                    $stmt->bind_param(
                        'iisiiii',
                        $id,
                        $id_destino,
                        $rol,
                        $id,
                        $tipo_personal,
                        $tipo_personal,
                        $id_destino
                    );

                } else {

                    $stmt->bind_param(
                        'iiiiii',
                        $id,
                        $id_destino,
                        $id,
                        $tipo_personal,
                        $tipo_personal,
                        $id_destino
                    );
                }

                if (!$stmt->execute()) {
                    throw new RuntimeException($stmt->error);
                }

                $agregados += $stmt->affected_rows;
            }

            $stmt->close();

            $conn->commit();

            mostrarNotificacion(
                $agregados . ' registro(s) agregado(s) correctamente.',
                'success',
                2000,
                true
            );

        } catch (Throwable $e) {

            if ($conn instanceof mysqli) {
                $conn->rollback();
            }

            error_log(
                'Error al agregar adscripción de personal: ' .
                $e->getMessage()
            );

            mostrarNotificacion(
                'No fue posible completar las adscripciones. Revisa el registro de errores.'
            );
        }
    }
}

/****FUNCIONES PARA ACTIVAR O DESACTYIVAR PERSONAL*/
if (!function_exists('cambiarEstadoPersonal')) {
    function cambiarEstadoPersonal(int $estado): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || !in_array($estado, [0, 1], true)) {
            mostrarNotificacion('Solicitud no válida.');
            return;
        }

        try {
            $conn = obtenerConexionPersonal();
            $stmt = $conn->prepare('UPDATE personal SET activo = ? WHERE id_personal = ?');
            $stmt->bind_param('ii', $estado, $id);

            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }

            if ($stmt->affected_rows === 0) {
                // Puede ser que el registro ya tuviera el estado solicitado.
                $stmt->close();
                mostrarNotificacion('El registro ya tenía ese estado o no existe.', 'info', 1800, true);
                return;
            }

            $stmt->close();
            mostrarNotificacion($estado === 1 ? 'Personal activado.' : 'Personal desactivado.', 'success', 1500, true);
        } catch (Throwable $e) {
            error_log('Error al cambiar estado del personal: ' . $e->getMessage());
            mostrarNotificacion('No fue posible cambiar el estado del registro.');
        }
    }
}

if (!function_exists('activar')) {
    function activar(): void
    {
        cambiarEstadoPersonal(1);
    }
}

if (!function_exists('desactivar')) {
    function desactivar(): void
    {
        cambiarEstadoPersonal(0);
    }
}

/**** FUNCIONES PARA ELIMINAR ADSCRIPCIONES DE PERSONAL ****/

if (!function_exists('eliminarAdscripcionPersonal')) {

    function eliminarAdscripcionPersonal(string $tipo): void
    {
        // Recuperar el ID de la adscripción
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!$id || $id <= 0) {
            mostrarNotificacion('Identificador de adscripción no válido.');
            return;
        }

        // Tablas y llaves primarias permitidas
        $relaciones = [

            'secretaria' => [
                'tabla' => 'personal_secretarias',
                'pk' => 'id_personal_secretarias'
            ],

            'unidad' => [
                'tabla' => 'personal_unidades',
                'pk' => 'id'
            ],

            'grupo' => [
                'tabla' => 'investigador_grupo',
                'pk' => 'id'
            ],

            'departamento' => [
                'tabla' => 'investigador_departamento',
                'pk' => 'id'
            ],

            'direccion' => [
                'tabla' => 'personal_direccion',
                'pk' => 'id_direccion'
            ],

            'laboratorio' => [
                'tabla' => 'investigador_laboratorio',
                'pk' => 'id'
            ]
        ];

        // Validar tipo de adscripción
        if (!isset($relaciones[$tipo])) {
            mostrarNotificacion('Tipo de adscripción no válido.');
            return;
        }

        $tabla = $relaciones[$tipo]['tabla'];
        $pk = $relaciones[$tipo]['pk'];

        try {

            $conn = obtenerConexionPersonal();

            // Eliminar exclusivamente la relación seleccionada
            $sql = "DELETE FROM `$tabla`
                    WHERE `$pk` = ?
                    LIMIT 1";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new RuntimeException($conn->error);
            }

            $stmt->bind_param('i', $id);

            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }

            $eliminados = $stmt->affected_rows;

            $stmt->close();

            if ($eliminados === 0) {
                mostrarNotificacion(
                    'La adscripción no existe o ya fue eliminada.',
                    'info',
                    1800,
                    true
                );
                return;
            }

            mostrarNotificacion(
                'Adscripción eliminada correctamente.',
                'success',
                1800,
                true
            );

        } catch (Throwable $e) {

            error_log(
                'Error al eliminar adscripción de personal: ' .
                $e->getMessage()
            );

            mostrarNotificacion(
                'No fue posible eliminar la adscripción. Revisa el registro de errores.'
            );
        }
    }
}

/***FUNCIONES DE SUBAREA****/

if (!function_exists('agregarPersonalUnidad')) {
    function agregarPersonalUnidad(): void
    {
        // Parámetros recibidos por GET
        $idUnidad  = filter_input(INPUT_GET, 'uni', FILTER_VALIDATE_INT);
        $idSubarea = filter_input(INPUT_GET, 'sa', FILTER_VALIDATE_INT);
        $rolParam  = filter_input(INPUT_GET, 'in', FILTER_VALIDATE_INT);
        $tipoPersonal = filter_input(INPUT_GET, 'tp', FILTER_VALIDATE_INT);

        // Personas seleccionadas por POST
        $personal = $_POST['personal'] ?? [];

        // Validar parámetros
        if (
            !$idUnidad || $idUnidad <= 0 ||
            $idSubarea === false || $idSubarea === null || $idSubarea < 0 ||
            !in_array($rolParam, [2, 3], true) ||
            !in_array($tipoPersonal, [1, 2], true)
        ) {
            mostrarNotificacion('Los parámetros de la adscripción no son válidos.', 'error');
            return;
        }

        // Validar rol
        $roles = [
            2 => 'integrante',
            3 => 'administrativo'
        ];

        $rol = $roles[$rolParam];

        // Validar selección
        if (!is_array($personal) || empty($personal)) {
            mostrarNotificacion('Selecciona al menos una persona.', 'warning');
            return;
        }

        // Obtener conexión
        $conn = obtenerConexionPersonal();

        if (!$conn instanceof mysqli) {
            mostrarNotificacion('No se pudo establecer la conexión con la base de datos.', 'error');
            return;
        }

        // Normalizar y eliminar IDs repetidos
        $personal = array_unique(
            array_filter(
                array_map('intval', $personal),
                fn($id) => $id > 0
            )
        );

        if (empty($personal)) {
            mostrarNotificacion('No se recibieron identificadores válidos.', 'warning');
            return;
        }

        $insertados = 0;
        $duplicados = 0;
        $noValidos = 0;

        try {
            $conn->begin_transaction();

            // Verificar tipo de personal
            $stmtTipo = $conn->prepare("
                SELECT id_tipo_personal
                FROM personal
                WHERE id_personal = ?
                LIMIT 1
            ");

            // Verificar si ya existe la adscripción
            $stmtExiste = $conn->prepare("
                SELECT id
                FROM personal_unidades
                WHERE id_unidades = ?
                  AND id_subarea = ?
                  AND id_personal = ?
                LIMIT 1
            ");

            // Insertar adscripción
            $stmtInsertar = $conn->prepare("
                INSERT INTO personal_unidades
                    (id_unidades, id_subarea, id_personal, rol)
                VALUES (?, ?, ?, ?)
            ");

            foreach ($personal as $idPersonal) {

                // Comprobar que existe y corresponde al tipo indicado
                $stmtTipo->bind_param('i', $idPersonal);
                $stmtTipo->execute();
                $stmtTipo->bind_result($tipoEncontrado);

                $existePersonal = $stmtTipo->fetch();
                $stmtTipo->free_result();

                if (!$existePersonal || (int)$tipoEncontrado !== $tipoPersonal) {
                    $noValidos++;
                    continue;
                }

                // Comprobar adscripción duplicada
                $stmtExiste->bind_param(
                    'iii',
                    $idUnidad,
                    $idSubarea,
                    $idPersonal
                );

                $stmtExiste->execute();
                $stmtExiste->bind_result($idRelacion);

                $yaExiste = $stmtExiste->fetch();
                $stmtExiste->free_result();

                if ($yaExiste) {
                    $duplicados++;
                    continue;
                }

                // Insertar
                $stmtInsertar->bind_param(
                    'iiis',
                    $idUnidad,
                    $idSubarea,
                    $idPersonal,
                    $rol
                );

                $stmtInsertar->execute();

                if ($stmtInsertar->affected_rows === 1) {
                    $insertados++;
                }
            }

            $stmtTipo->close();
            $stmtExiste->close();
            $stmtInsertar->close();

            $conn->commit();

            // Resultado
            $mensaje = "Personas agregadas: $insertados.";

            if ($duplicados > 0) {
                $mensaje .= " Adscripciones duplicadas: $duplicados.";
            }

            if ($noValidos > 0) {
                $mensaje .= " Personas no válidas para este tipo: $noValidos.";
            }

            mostrarNotificacion(
                $mensaje,
                $insertados > 0 ? 'success' : 'warning',
                5000,
                true
            );

        } catch (Throwable $e) {

            $conn->rollback();

            error_log('Error en agregarPersonalUnidad(): ' . $e->getMessage());

            mostrarNotificacion(
                'Ocurrió un error al registrar las adscripciones.',
                'error'
            );
        }
    }
}


if (!function_exists('agregarPersonalSecSub')) {
    function agregarPersonalSecSub(): void
    {
        // Parámetros recibidos por GET
        $idSecretaria = filter_input(INPUT_GET, 'sec', FILTER_VALIDATE_INT);
        $idSubarea = filter_input(INPUT_GET, 'sa', FILTER_VALIDATE_INT);
        $idDepSubarea = filter_input(INPUT_GET, 'dep', FILTER_VALIDATE_INT);
        $rolParam = filter_input(INPUT_GET, 'in', FILTER_VALIDATE_INT);
        $tipoPersonal = filter_input(INPUT_GET, 'tp', FILTER_VALIDATE_INT);

        // Personas seleccionadas por POST
        $personal = $_POST['personal'] ?? [];

        // Validar parámetros
        if (
            !$idSecretaria || $idSecretaria <= 0 ||
            $idSubarea === false || $idSubarea === null || $idSubarea < 0 ||
            $idDepSubarea === false || $idDepSubarea === null || $idDepSubarea < 0 ||
            !in_array($rolParam, [1, 2, 3], true) ||
            !in_array($tipoPersonal, [1, 2], true)
        ) {
            mostrarNotificacion(
                'Los parámetros de la adscripción no son válidos.',
                'error'
            );
            return;
        }

        // Correspondencia de roles
        $roles = [
            1 => 'responsable',
            2 => 'integrante',
            3 => 'administrativo'
        ];

        $rol = $roles[$rolParam];

        // Validar selección
        if (!is_array($personal) || empty($personal)) {
            mostrarNotificacion(
                'Selecciona al menos una persona.',
                'warning'
            );
            return;
        }

        // Obtener conexión
        $conn = obtenerConexionPersonal();

        if (!$conn instanceof mysqli) {
            mostrarNotificacion(
                'No se pudo establecer la conexión con la base de datos.',
                'error'
            );
            return;
        }

        // Normalizar IDs y eliminar duplicados
        $personal = array_unique(
            array_filter(
                array_map('intval', $personal),
                fn($id) => $id > 0
            )
        );

        if (empty($personal)) {
            mostrarNotificacion(
                'No se recibieron identificadores válidos.',
                'warning'
            );
            return;
        }

        $insertados = 0;
        $duplicados = 0;
        $noValidos = 0;

        try {
            $conn->begin_transaction();

            // Verificar tipo de personal
            $stmtTipo = $conn->prepare("
                SELECT id_tipo_personal
                FROM personal
                WHERE id_personal = ?
                LIMIT 1
            ");

            // Verificar si ya existe la adscripción
            $stmtExiste = $conn->prepare("
                SELECT id_personal_secretarias
                FROM personal_secretarias
                WHERE id_secretarias = ?
                  AND id_subarea = ?
                  AND id_dep_subarea = ?
                  AND id_personal = ?
                LIMIT 1
            ");

            // Insertar adscripción
            $stmtInsertar = $conn->prepare("
                INSERT INTO personal_secretarias
                    (id_secretarias, id_subarea, id_dep_subarea, id_personal, rol)
                VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($personal as $idPersonal) {

                // Verificar que la persona exista y corresponda al tipo
                $tipoEncontrado = null;

                $stmtTipo->bind_param('i', $idPersonal);
                $stmtTipo->execute();
                $stmtTipo->bind_result($tipoEncontrado);

                $existePersonal = $stmtTipo->fetch();
                $stmtTipo->free_result();

                if (
                    !$existePersonal ||
                    (int)$tipoEncontrado !== $tipoPersonal
                ) {
                    $noValidos++;
                    continue;
                }

                // Comprobar adscripción duplicada
                $stmtExiste->bind_param(
                    'iiii',
                    $idSecretaria,
                    $idSubarea,
                    $idDepSubarea,
                    $idPersonal
                );

                $stmtExiste->execute();
                $stmtExiste->bind_result($idRelacion);

                $yaExiste = $stmtExiste->fetch();
                $stmtExiste->free_result();

                if ($yaExiste) {
                    $duplicados++;
                    continue;
                }

                // Insertar adscripción
                $stmtInsertar->bind_param(
                    'iiiis',
                    $idSecretaria,
                    $idSubarea,
                    $idDepSubarea,
                    $idPersonal,
                    $rol
                );

                $stmtInsertar->execute();

                if ($stmtInsertar->affected_rows === 1) {
                    $insertados++;
                }
            }

            $stmtTipo->close();
            $stmtExiste->close();
            $stmtInsertar->close();

            $conn->commit();

            // Construir mensaje
            $mensaje = "Personas agregadas: $insertados.";

            if ($duplicados > 0) {
                $mensaje .= " Adscripciones duplicadas: $duplicados.";
            }

            if ($noValidos > 0) {
                $mensaje .= " Personas no válidas para este tipo: $noValidos.";
            }

            mostrarNotificacion(
                $mensaje,
                $insertados > 0 ? 'success' : 'warning',
                5000,
                true
            );

        } catch (Throwable $e) {

            $conn->rollback();

            error_log(
                'Error en agregarPersonalSecSub(): ' . $e->getMessage()
            );

            mostrarNotificacion(
                'Ocurrió un error al registrar las adscripciones.',
                'error'
            );
        }
    }
}
/******FUNCIONES PARA RESPONSABLES ---*****/

if (!function_exists('actualizarResponsableArea')) {
    function actualizarResponsableArea(): void
    {
        // ==========================================
        // 1. RECIBIR PARÁMETROS
        // ==========================================

        $area = filter_input(INPUT_GET, 'area', FILTER_VALIDATE_INT);

        $idPersonal = filter_input(
            INPUT_POST,
            'personal',
            FILTER_VALIDATE_INT
        );

        if (
            !$area ||
            !in_array($area, [1, 2, 3, 4, 5], true) ||
            !$idPersonal ||
            $idPersonal <= 0
        ) {
            mostrarNotificacion(
                'Los parámetros de asignación no son válidos.',
                'error'
            );
            return;
        }

        // Dirección siempre corresponde al registro 1
        if ($area === 1) {
            $idArea = 1;
        } else {
            $idArea = filter_input(
                INPUT_GET,
                'sa',
                FILTER_VALIDATE_INT
            );

            if (!$idArea || $idArea <= 0) {
                mostrarNotificacion(
                    'No se recibió un identificador de área válido.',
                    'error'
                );
                return;
            }
        }

        // ==========================================
        // 2. CONFIGURACIÓN DE TABLAS
        // ==========================================

        $configuracion = [

            // DIRECCIÓN
            1 => [
                'tabla_area' => 'direccion',
                'pk_area' => 'id_direccion',
                'tabla_personal' => 'personal_direccion',
                'pk_personal' => 'id_direccion',
                'fk_area' => 'id_organigrama',
                'fk_personal' => 'id_personal',
                'insert' => "
                    INSERT INTO personal_direccion
                        (id_organigrama, id_personal, rol)
                    VALUES (?, ?, 'responsable')
                ",
                'orden' => 'ap'
            ],

            // SECRETARÍAS
            2 => [
                'tabla_area' => 'secretarias',
                'pk_area' => 'id_secretarias',
                'tabla_personal' => 'personal_secretarias',
                'pk_personal' => 'id_personal_secretarias',
                'fk_area' => 'id_secretarias',
                'fk_personal' => 'id_personal',
                'insert' => "
                    INSERT INTO personal_secretarias
                        (id_secretarias, id_subarea, id_dep_subarea,
                         id_personal, rol)
                    VALUES (?, 0, 0, ?, 'responsable')
                ",
                'orden' => 'ap'
            ],

            // UNIDADES DE APOYO
            3 => [
                'tabla_area' => 'unidades',
                'pk_area' => 'id_unidades',
                'tabla_personal' => 'personal_unidades',
                'pk_personal' => 'id',
                'fk_area' => 'id_unidades',
                'fk_personal' => 'id_personal',
                'insert' => "
                    INSERT INTO personal_unidades
                        (id_unidades, id_subarea, id_personal, rol)
                    VALUES (?, 0, ?, 'responsable')
                ",
                'orden' => 'ap'
            ],

            // DEPARTAMENTOS
            4 => [
                'tabla_area' => 'departamentos',
                'pk_area' => 'id_departamento',
                'tabla_personal' => 'investigador_departamento',
                'pk_personal' => 'id',
                'fk_area' => 'id_departamento',
                'fk_personal' => 'id_investigador',
                'insert' => "
                    INSERT INTO investigador_departamento
                        (id_investigador, id_departamento, rol)
                    VALUES (?, ?, 'responsable')
                ",
                'orden' => 'pa'
            ],

            // GRUPOS
            5 => [
                'tabla_area' => 'grupos',
                'pk_area' => 'id_grupo',
                'tabla_personal' => 'investigador_grupo',
                'pk_personal' => 'id',
                'fk_area' => 'id_grupo',
                'fk_personal' => 'id_investigador',
                'insert' => "
                    INSERT INTO investigador_grupo
                        (id_investigador, id_grupo, rol)
                    VALUES (?, ?, 'responsable')
                ",
                'orden' => 'pa'
            ]
        ];

        $cfg = $configuracion[$area];

        $conn = obtenerConexionPersonal();

        if (!$conn instanceof mysqli) {
            mostrarNotificacion(
                'No se pudo establecer la conexión con la base de datos.',
                'error'
            );
            return;
        }

        try {

            $conn->begin_transaction();

            // ==========================================
            // 3. VERIFICAR QUE EXISTA LA PERSONA
            // ==========================================

            $stmt = $conn->prepare("
                SELECT id_personal
                FROM personal
                WHERE id_personal = ?
                LIMIT 1
            ");

            $stmt->bind_param('i', $idPersonal);
            $stmt->execute();
            $stmt->bind_result($idEncontrado);

            $personaExiste = $stmt->fetch();

            $stmt->close();

            if (!$personaExiste) {
                throw new Exception(
                    'La persona seleccionada no existe.'
                );
            }

            // ==========================================
            // 4. VERIFICAR QUE EL ÁREA NO TENGA RESPONSABLE
            // ==========================================

            $sqlArea = "
                SELECT responsable
                FROM {$cfg['tabla_area']}
                WHERE {$cfg['pk_area']} = ?
                FOR UPDATE
            ";

            $stmtArea = $conn->prepare($sqlArea);

            $stmtArea->bind_param('i', $idArea);
            $stmtArea->execute();
            $stmtArea->bind_result($responsableActual);

            $areaExiste = $stmtArea->fetch();

            $stmtArea->close();

            if (!$areaExiste) {
                throw new Exception(
                    'El área seleccionada no existe.'
                );
            }

            if ($responsableActual !== null) {
                throw new Exception(
                    'Esta área ya tiene un responsable asignado.'
                );
            }

            // ==========================================
            // 5. ACTUALIZAR RESPONSABLE EN TABLA DE ÁREA
            // ==========================================

            $sqlActualizar = "
                UPDATE {$cfg['tabla_area']}
                SET responsable = ?
                WHERE {$cfg['pk_area']} = ?
                  AND responsable IS NULL
            ";

            $stmtActualizar = $conn->prepare($sqlActualizar);

            $stmtActualizar->bind_param(
                'ii',
                $idPersonal,
                $idArea
            );

            $stmtActualizar->execute();

            if ($stmtActualizar->affected_rows !== 1) {
                throw new Exception(
                    'No fue posible asignar el responsable al área.'
                );
            }

            $stmtActualizar->close();

            // ==========================================
            // 6. BUSCAR RELACIÓN EXISTENTE
            // ==========================================

            $sqlBuscar = "
                SELECT {$cfg['pk_personal']}
                FROM {$cfg['tabla_personal']}
                WHERE {$cfg['fk_area']} = ?
                  AND {$cfg['fk_personal']} = ?
                ORDER BY {$cfg['pk_personal']}
                LIMIT 1
                FOR UPDATE
            ";

            $stmtBuscar = $conn->prepare($sqlBuscar);

            $stmtBuscar->bind_param(
                'ii',
                $idArea,
                $idPersonal
            );

            $stmtBuscar->execute();
            $stmtBuscar->bind_result($idRelacion);

            $relacionExiste = $stmtBuscar->fetch();

            $stmtBuscar->close();

            // ==========================================
            // 7. ACTUALIZAR O INSERTAR RELACIÓN
            // ==========================================

            if ($relacionExiste) {

                // Ya existe: actualizar rol
                $sqlRol = "
                    UPDATE {$cfg['tabla_personal']}
                    SET rol = 'responsable'
                    WHERE {$cfg['pk_personal']} = ?
                ";

                $stmtRol = $conn->prepare($sqlRol);

                $stmtRol->bind_param('i', $idRelacion);
                $stmtRol->execute();
                $stmtRol->close();

            } else {

                // No existe: insertar relación
                $stmtInsertar = $conn->prepare($cfg['insert']);

                if ($cfg['orden'] === 'ap') {
                    $stmtInsertar->bind_param(
                        'ii',
                        $idArea,
                        $idPersonal
                    );
                } else {
                    $stmtInsertar->bind_param(
                        'ii',
                        $idPersonal,
                        $idArea
                    );
                }

                $stmtInsertar->execute();
                $stmtInsertar->close();
            }

            // ==========================================
            // 8. CONFIRMAR TRANSACCIÓN
            // ==========================================

            $conn->commit();

            mostrarNotificacion(
                'El responsable se asignó correctamente.',
                'success',
                5000,
                true
            );

        } catch (Throwable $e) {

            $conn->rollback();

            error_log(
                'Error en actualizarResponsableArea(): ' .
                $e->getMessage()
            );

            mostrarNotificacion(
                $e instanceof mysqli_sql_exception
                    ? 'Ocurrió un error al guardar la asignación.'
                    : $e->getMessage(),
                'error'
            );
        }
    }
}


if (!function_exists('eliminarResponsableArea')) {
    function eliminarResponsableArea(): void
    {
        // ==========================================
        // 1. RECIBIR PARÁMETROS
        // ==========================================

        $area = filter_input(INPUT_GET, 'area', FILTER_VALIDATE_INT);
        $idpd = filter_input(INPUT_GET, 'idpd', FILTER_VALIDATE_INT);
        $idArea = filter_input(INPUT_GET, 'idd', FILTER_VALIDATE_INT);
        $idResponsable = filter_input(INPUT_GET, 'resp', FILTER_VALIDATE_INT);

        if (
            !$area ||
            !in_array($area, [1, 2, 3, 4, 5], true) ||
            !$idpd || $idpd <= 0 ||
            !$idArea || $idArea <= 0 ||
            !$idResponsable || $idResponsable <= 0
        ) {
            mostrarNotificacion(
                'Los parámetros para eliminar al responsable no son válidos.',
                'error'
            );
            return;
        }

        // ==========================================
        // 2. CONFIGURACIÓN DE TABLAS
        // ==========================================

       $configuracion = [

			// DIRECCIÓN: eliminar relación
			1 => [
				'tabla_area' => 'direccion',
				'pk_area' => 'id_direccion',
				'tabla_personal' => 'personal_direccion',
				'pk_personal' => 'id_direccion',
				'fk_area' => 'id_organigrama',
				'fk_personal' => 'id_personal',
				'accion' => 'eliminar'
			],

			// SECRETARÍAS: eliminar relación
			2 => [
				'tabla_area' => 'secretarias',
				'pk_area' => 'id_secretarias',
				'tabla_personal' => 'personal_secretarias',
				'pk_personal' => 'id_personal_secretarias',
				'fk_area' => 'id_secretarias',
				'fk_personal' => 'id_personal',
				'accion' => 'eliminar'
			],

			// UNIDADES: conservar relación
			3 => [
				'tabla_area' => 'unidades',
				'pk_area' => 'id_unidades',
				'tabla_personal' => 'personal_unidades',
				'pk_personal' => 'id',
				'fk_area' => 'id_unidades',
				'fk_personal' => 'id_personal',
				'accion' => 'actualizar'
			],

			// DEPARTAMENTOS: conservar relación
			4 => [
				'tabla_area' => 'departamentos',
				'pk_area' => 'id_departamento',
				'tabla_personal' => 'investigador_departamento',
				'pk_personal' => 'id',
				'fk_area' => 'id_departamento',
				'fk_personal' => 'id_investigador',
				'accion' => 'actualizar'
			],

			// GRUPOS: conservar relación
			5 => [
				'tabla_area' => 'grupos',
				'pk_area' => 'id_grupo',
				'tabla_personal' => 'investigador_grupo',
				'pk_personal' => 'id',
				'fk_area' => 'id_grupo',
				'fk_personal' => 'id_investigador',
				'accion' => 'actualizar'
			]
		];

        $cfg = $configuracion[$area];

        $conn = obtenerConexionPersonal();

        if (!$conn instanceof mysqli) {
            mostrarNotificacion(
                'No se pudo establecer la conexión con la base de datos.',
                'error'
            );
            return;
        }

        try {

            $conn->begin_transaction();

            // ==========================================
            // 3. VERIFICAR QUE EXISTA LA PERSONA
            // ==========================================

            $stmtPersona = $conn->prepare("
                SELECT id_personal
                FROM personal
                WHERE id_personal = ?
                LIMIT 1
            ");

            $stmtPersona->bind_param('i', $idResponsable);
            $stmtPersona->execute();
            $stmtPersona->bind_result($idEncontrado);

            $personaExiste = $stmtPersona->fetch();

            $stmtPersona->close();

            if (!$personaExiste) {
                throw new Exception(
                    'La persona indicada no existe en el directorio.'
                );
            }

			// ==========================================
			// 4. ELIMINAR O ACTUALIZAR RELACIÓN
			// ==========================================

			if ($cfg['accion'] === 'eliminar') {

				// Dirección y secretarías:
				// eliminar completamente el registro de personal

				$sqlPersonal = "
					DELETE FROM {$cfg['tabla_personal']}
					WHERE {$cfg['pk_personal']} = ?
					  AND {$cfg['fk_area']} = ?
					  AND {$cfg['fk_personal']} = ?
					  AND rol = 'responsable'
				";

			} else {

				// Unidades, departamentos y grupos:
				// conservar adscripción y cambiar el rol

				$sqlPersonal = "
					UPDATE {$cfg['tabla_personal']}
					SET rol = 'integrante'
					WHERE {$cfg['pk_personal']} = ?
					  AND {$cfg['fk_area']} = ?
					  AND {$cfg['fk_personal']} = ?
					  AND rol = 'responsable'
				";
			}

			$stmtPersonal = $conn->prepare($sqlPersonal);

			$stmtPersonal->bind_param(
				'iii',
				$idpd,
				$idArea,
				$idResponsable
			);

			$stmtPersonal->execute();

			if ($stmtPersonal->affected_rows !== 1) {
				throw new Exception(
					'La relación de personal no corresponde al responsable indicado.'
				);
			}

			$stmtPersonal->close();

            // ==========================================
            // 5. LIBERAR RESPONSABLE EN TABLA DE ÁREA
            // ==========================================

            $sqlArea = "
                UPDATE {$cfg['tabla_area']}
                SET responsable = NULL
                WHERE {$cfg['pk_area']} = ?
                  AND responsable = ?
            ";

            $stmtArea = $conn->prepare($sqlArea);

            $stmtArea->bind_param(
                'ii',
                $idArea,
                $idResponsable
            );

            $stmtArea->execute();

            if ($stmtArea->affected_rows !== 1) {
                throw new Exception(
                    'El responsable registrado en el área no coincide con la persona indicada.'
                );
            }

            $stmtArea->close();

            // ==========================================
            // 6. CONFIRMAR TRANSACCIÓN
            // ==========================================

            $conn->commit();

            mostrarNotificacion(
                'El responsable fue retirado correctamente.',
                'success',
                5000,
                true
            );

        } catch (Throwable $e) {

            $conn->rollback();

            error_log(
                'Error en eliminarResponsableArea(): ' .
                $e->getMessage()
            );

            mostrarNotificacion(
                $e instanceof mysqli_sql_exception
                    ? 'Ocurrió un error al eliminar al responsable.'
                    : $e->getMessage(),
                'error'
            );
        }
    }
}
