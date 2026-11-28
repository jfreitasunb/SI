<?php
  require_once("head_manager.php");

  if (isset($_GET['idmod']) && ctype_digit((string)$_GET['idmod']))
  {
    $idmod = (int)$_GET['idmod'];
    $can_write = isset($_SESSION['permission']) && (int)$_SESSION['permission'] === 2;

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['target_login']))
    {
      exige_escrita();

      $target_login = trim((string)$_POST['target_login']);
      $new_perm = (isset($_POST['permission']) && ctype_digit((string)$_POST['permission']))
        ? (int)$_POST['permission']
        : -1;

      if ($target_login === '' || $target_login === 'root') {
        http_response_code(403);
        die(error("Não é permitido alterar as permissões deste usuário."));
      }
      if (!in_array($new_perm, array(0, 1, 2), true)) {
        http_response_code(400);
        die(error("Valor de permissão inválido."));
      }

      db_query(
        "UPDATE permission SET permission = ? WHERE login = ? AND idmodule = ?",
        array($new_perm, $target_login, $idmod)
      );
    }

    $result = db_query("SELECT name FROM module WHERE idmodule = ?", array($idmod));
    $tab = db_fetch_array($result, 0);
    db_free_result($result);
    if (!$tab) {
      http_response_code(404);
      die(error("Módulo não encontrado."));
    }
?>
<html>
  <head>
    <meta charset="UTF-8">
    <link type="text/css" rel="stylesheet" href="../../global/grafic.css">
    <script type="text/javascript">
      function atribuirPermissao(login, rowIdx)
      {
        var radios = document.getElementsByName("permission_" + rowIdx);
        var selected = null;
        for (var j = 0; j < radios.length; j++) {
          if (radios[j].checked) {
            selected = radios[j].value;
            break;
          }
        }
        if (selected === null) {
          return false;
        }
        var form = document.getElementById("form_update_right");
        form.elements["target_login"].value = login;
        form.elements["permission"].value = selected;
        form.submit();
        return false;
      }
    </script>
  </head>
  <body>
    <table class="big">
    <tr>
      <td class="header" align="center">
        <h1>Permiss&otilde;es para o m&oacute;dulo :<br>"<?php echo h($tab['name']); ?>"</h1>
      </td>
    </tr>
    <tr>
      <td>
        <table align="center">
        <tr>
          <td class="header" align="center" rowspan="2" valign="middle">
            Login usu&aacute;rio :
          </td>
          <td class="header" align="center" rowspan="2" valign="middle">
            Nome :
          </td>
          <td class="header" align="center" rowspan="2" valign="middle">
            Sobrenome :
          </td>
          <td colspan="3" class="header" align="center">
            Permiss&otilde;es
          </td>
          <td class="header" rowspan="2"></td>
        </tr>
        <tr>
          <td class="header">nenhuma</td>
          <td class="header">leitura</td>
          <td class="header">leitura/escritura</td>
        </tr>
<?php
    $result = db_query(
      "SELECT p.login, u.name, u.firstname, p.permission
       FROM permission p, users u, admin a
       WHERE p.idmodule = ? AND u.coduser = a.coduser AND a.login = p.login
       ORDER BY p.login",
      array($idmod)
    );
    $count = db_num_rows($result);
    for ($i = 0; $i < $count; $i++)
    {
      $row = db_fetch_array($result, $i);
      $is_disabled = (!$can_write || $row['login'] === 'root');
      $perm_val = (int)$row['permission'];
?>
        <tr>
          <td class="data" align="center">
            <b><?php echo h($row['login']); ?></b>
          </td>
          <td class="data" align="center">
            <?php echo h($row['firstname']); ?>
          </td>
          <td class="data" align="center">
            <?php echo h($row['name']); ?>
          </td>
          <td class="data" align="center">
            <input type="radio" <?php if ($is_disabled) echo 'disabled'; ?> name="permission_<?php echo $i; ?>" value="0" <?php if ($perm_val === 0) echo 'checked'; ?>>
          </td>
          <td class="data" align="center">
            <input type="radio" <?php if ($is_disabled) echo 'disabled'; ?> name="permission_<?php echo $i; ?>" value="1" <?php if ($perm_val === 1) echo 'checked'; ?>>
          </td>
          <td class="data" align="center">
            <input type="radio" <?php if ($is_disabled) echo 'disabled'; ?> name="permission_<?php echo $i; ?>" value="2" <?php if ($perm_val === 2) echo 'checked'; ?>>
          </td>
          <td class="header">
<?php
          if (!$is_disabled)
          {
?>
            <a href="#" class="menu" onclick="return atribuirPermissao(<?php echo js_str($row['login']); ?>, <?php echo $i; ?>);">Atribuir</a>
<?php
          }
?>
          </td>
        </tr>
<?php
    }
    db_free_result($result);
?>
        </table>
        <?php if ($can_write) { ?>
        <form id="form_update_right" method="POST" action="modif_rights.php?idmod=<?php echo $idmod; ?>" style="display:none;">
          <input type="hidden" name="target_login" value="">
          <input type="hidden" name="permission" value="">
        </form>
        <?php } ?>
      </td>
    </tr>
    <tr>
      <td align="center">
        <input type="button" value="Fechar Janela" onclick="window.close();">
      </td>
    </tr>
    </table>
  </body>
</html>
<?php
  }
  else
  {
    http_response_code(400);
    error("Módulo inválido.");
  }
  db_close($idconn);
?>
