<?php
  require("head_conta_SI.php");
  exige_post();
  exige_escrita();

  $alvo_login = isset($_POST['login']) ? trim((string)$_POST['login']) : '';
  if ($alvo_login === '' || strtolower($alvo_login) === 'root') {
      http_response_code(403);
      die(error("Operação não permitida para este usuário."));
  }

  $mensagem = '';
  if (isset($_POST['retira']) && $_POST['retira'] === "sim")
  {
      $res0 = db_query(
          "SELECT u.name, u.firstname FROM users u, admin ad WHERE ad.coduser = u.coduser AND ad.login = ?",
          array($alvo_login)
      );
      $nome = db_fetch_array($res0);
      db_free_result($res0);

      db_query("DELETE FROM permission WHERE login = ?", array($alvo_login));
      db_query("DELETE FROM admin WHERE login = ?", array($alvo_login));

      $nome_exib = $nome ? trim($nome['name'] . ' ' . $nome['firstname']) : $alvo_login;
      $mensagem = "O usuário " . $nome_exib . " não tem mais permissão de acesso ao SI.";
  }
  else
  {
      if (isset($_POST['droits']) && is_array($_POST['droits'])) {
          $res_mods = db_query("SELECT idmodule FROM module", array());
          $modulos_validos = array();
          $n_mods = db_num_rows($res_mods);
          for ($k = 0; $k < $n_mods; $k++) {
              $row_m = db_fetch_array($res_mods, $k);
              $modulos_validos[(int)$row_m['idmodule']] = true;
          }
          db_free_result($res_mods);

          foreach ($_POST['droits'] as $idmod_key => $perm_val) {
              if (!ctype_digit((string)$idmod_key)) continue;
              $idmod = (int)$idmod_key;
              if (!isset($modulos_validos[$idmod])) continue;
              if (!in_array((string)$perm_val, array('0', '1', '2'), true)) continue;

              $res_upd = db_query(
                  "UPDATE permission SET permission = ? WHERE login = ? AND idmodule = ?",
                  array((int)$perm_val, $alvo_login, $idmod)
              );
              if (db_affected_rows($res_upd) === 0) {
                  db_query(
                      "INSERT INTO permission (login, idmodule, permission) VALUES (?, ?, ?)",
                      array($alvo_login, $idmod, (int)$perm_val)
                  );
              }
          }
      }
      $mensagem = "Dados modificados com sucesso.";
  }
  db_close($idconn);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link type="text/css" rel="stylesheet" href="../../global/grafic.css?v=<?php echo (int)@filemtime(__DIR__ . '/../../global/grafic.css'); ?>">
  <style>
    html, body {
      margin: 0;
      padding: 0;
      background: var(--si-surface, #ffffff);
    }

    .si-conta-body {
      padding: 28px 24px 32px;
      display: flex;
      justify-content: center;
    }

    .si-conta-success {
      width: 100%;
      max-width: 620px;
      padding: 18px 20px;
      border-radius: 8px;
      background: var(--unb-green-soft, #e6f2ec);
      border: 1px solid #b7dec9;
      color: var(--unb-green-dark, #004d26);
      font-size: 14.5px;
      font-weight: 600;
      text-align: center;
    }
  </style>
</head>
<body>
  <div class="si-conta-body">
    <div class="si-conta-success" role="status">
      <?php echo h($mensagem); ?>
    </div>
  </div>
</body>
</html>
