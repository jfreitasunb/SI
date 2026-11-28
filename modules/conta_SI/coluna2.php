<?php
  require("head_conta_SI.php");

  $can_write = isset($_SESSION['permission']) && (int)$_SESSION['permission'] >= 2;
  $usuario = isset($_POST['login']) ? trim((string)$_POST['login']) : '';
  $nome_completo = '';
  $permissoes = array();
  $erro_msg = '';

  if ($usuario !== '') {
      if (strtolower($usuario) === 'root') {
          $erro_msg = "Não é permitido alterar as permissões do usuário root por esta tela.";
      } else {
          $res_user = db_query(
              "SELECT ad.login, u.name, u.firstname FROM admin ad INNER JOIN users u ON u.coduser = ad.coduser WHERE ad.login = ?",
              array($usuario)
          );
          $dados_user = db_fetch_array($res_user);
          db_free_result($res_user);

          if (!$dados_user) {
              $erro_msg = "Usuário não encontrado na lista de contas do SI.";
          } else {
              $nome_completo = trim($dados_user['name'] . ' ' . $dados_user['firstname']);
              $res_perm = db_query(
                  "SELECT m.idmodule, m.name, COALESCE(p.permission, 0) AS permission
                   FROM module m
                   LEFT JOIN permission p ON p.idmodule = m.idmodule AND p.login = ?
                   ORDER BY m.idmodule",
                  array($usuario)
              );
              $nb_perm = db_num_rows($res_perm);
              for ($y = 0; $y < $nb_perm; $y++) {
                  $permissoes[] = db_fetch_array($res_perm, $y);
              }
              db_free_result($res_perm);
          }
      }
  }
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
      padding: 24px 24px 32px;
      display: flex;
      justify-content: center;
    }

    .si-conta-box {
      width: 100%;
      max-width: 680px;
      background: var(--si-surface, #ffffff);
      border: 1px solid var(--si-border, #d0dbe6);
      border-radius: var(--si-radius, 10px);
      box-shadow: var(--si-shadow-sm, 0 1px 2px rgba(0, 34, 68, 0.06));
      overflow: hidden;
    }

    .si-conta-box-head {
      background: var(--unb-blue-mid, #004a8f);
      color: #ffffff;
      padding: 12px 18px;
      font-size: 14.5px;
      font-weight: 600;
    }

    .si-conta-box-content {
      padding: 20px 22px 22px;
    }

    .si-conta-empty {
      text-align: center;
      padding: 26px 18px;
      color: var(--si-text-muted, #435368);
      font-size: 14px;
    }

    .si-conta-error {
      padding: 14px 16px;
      border-radius: 8px;
      background: #fef2f2;
      border: 1px solid #fecaca;
      color: var(--si-danger, #b91c1c);
      font-size: 14px;
    }

    .si-conta-table {
      width: 100%;
      border-collapse: collapse;
    }

    .si-conta-table tr {
      border-bottom: 1px solid #eef2f6;
    }

    .si-conta-table td {
      padding: 9px 6px;
      font-size: 14px;
    }

    .si-conta-table td:last-child {
      text-align: right;
    }

    .si-conta-actions {
      margin-top: 18px;
      padding-top: 14px;
      border-top: 1px solid #eef2f6;
      display: flex;
      justify-content: flex-end;
    }
  </style>
</head>
<body>
  <div class="si-conta-body">
    <div class="si-conta-box">
      <div class="si-conta-box-head">
        <?php if ($nome_completo !== ''): ?>
          Permissões de <?php echo h($nome_completo); ?> (<?php echo h($usuario); ?>)
        <?php else: ?>
          Permissões da Conta SI
        <?php endif; ?>
      </div>

      <div class="si-conta-box-content">
        <?php if ($erro_msg !== ''): ?>
          <div class="si-conta-error" role="alert"><?php echo h($erro_msg); ?></div>
        <?php elseif ($usuario === ''): ?>
          <div class="si-conta-empty">
            Selecione um usuário na barra acima e clique em <strong>Selecionar</strong> para consultar ou alterar as permissões da conta SI.
          </div>
        <?php else: ?>
          <form method="POST" name="utilisateur" action="modif_si.php">
            <input type="hidden" name="login" value="<?php echo h($usuario); ?>">
            <table class="si-conta-table">
              <tr>
                <td><strong>Retirar o usuário do SI:</strong></td>
                <td>
                  <select name="retira" <?php if (!$can_write) echo 'disabled'; ?>>
                    <option value="nao" selected>Não</option>
                    <option value="sim">Sim</option>
                  </select>
                </td>
              </tr>
              <?php foreach ($permissoes as $tab3): ?>
              <tr>
                <td><strong><?php echo h($tab3['name']); ?></strong></td>
                <td>
                  <select name="droits[<?php echo (int)$tab3['idmodule']; ?>]" <?php if (!$can_write) echo 'disabled'; ?>>
                    <option value="0" <?php if ((int)$tab3['permission'] === 0) echo 'selected'; ?>>sem permissão</option>
                    <option value="1" <?php if ((int)$tab3['permission'] === 1) echo 'selected'; ?>>somente leitura</option>
                    <option value="2" <?php if ((int)$tab3['permission'] === 2) echo 'selected'; ?>>leitura e escrita</option>
                  </select>
                </td>
              </tr>
              <?php endforeach; ?>
            </table>

            <?php if ($can_write): ?>
            <div class="si-conta-actions">
              <input type="submit" value="Modificar">
            </div>
            <?php endif; ?>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>
<?php
  db_close($idconn);
?>
