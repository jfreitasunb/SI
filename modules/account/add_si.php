<?php
  require("head_account.php");
  require_once("c_admin.php");

  // Criacao de conta SI exige permissao no modulo conta_SI (91), nunca apenas self-service (72).
  if (!verif_permission(91)) {
      http_response_code(403);
      die(error("Acesso negado."));
  }

  $cu = (isset($_GET['cu']) && ctype_digit((string)$_GET['cu'])) ? (int)$_GET['cu'] : 0;
  if ($cu <= 0) {
      http_response_code(400);
      die(error("Usuario invalido."));
  }

  $query = "select idmodule,name from module order by name";
  $result = db_query($query);
  $count = db_num_rows($result);

  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prec']) && $_POST['prec'] == "si")
  {
     exige_escrita();
     $novo_login = isset($_POST['login']) ? trim((string)$_POST['login']) : '';
     $pass1 = isset($_POST['pass1']) ? (string)$_POST['pass1'] : '';
     $pass2 = isset($_POST['pass2']) ? (string)$_POST['pass2'] : '';

     if ($novo_login === '' || strtolower($novo_login) === 'root') {
         http_response_code(403);
         die(error("Login invalido ou nao permitido."));
     }
     if ($pass1 === '' || $pass1 !== $pass2) {
         http_response_code(400);
         die(error("Senha invalida ou confirmacao nao confere."));
     }

     $account = new c_admin;
     $account->set_login($novo_login);
     $account->set_passwd($pass1);
     $account->set_coduser($cu);
     $account->create_account();

     if (isset($_POST['droits']) && is_array($_POST['droits'])) {
         $i = 0;
         foreach ($_POST['droits'] as $arr)
         {
           if (!in_array((string)$arr, array('0', '1', '2'), true)) { $i += 1; continue; }
           $tab = db_fetch_array($result, $i);
           if (!$tab) break;
           db_query("update permission set permission=? where login=? and idmodule=?", array((int)$arr, $account->get_login(), $tab['idmodule']));
           $i += 1;
         }
     }
  }

  $loginsi = "";
  if (isset($_GET['un']) && $_GET['un'] != 0)
  {
    $res1 = db_query("select login from unix where coduser=?", array($cu));
    $blo1 = db_fetch_array($res1, 0);
    if ($blo1) $loginsi = $blo1['login'];
    db_free_result($res1);
  }
  elseif (isset($_GET['sa']) && $_GET['sa'] != 0)
  {
    $res2 = db_query("select login from samba where coduser=?", array($cu));
    $blo2 = db_fetch_array($res2, 0);
    if ($blo2) $loginsi = $blo2['login'];
    db_free_result($res2);
  }
?>
<html>
  <head>
    <meta charset="UTF-8">
    <link type="text/css" rel="stylesheet" href="../../global/grafic.css">
  </head>
  <body>
    <form method="POST" action="add_si.php?cu=<?php echo $cu; ?>">
    <input type="hidden" name="prec" value="si">
    <table class="big">
    <tr>
      <td class="header" align="center">
        <h1>Cria&ccedil;&atilde;o de uma conta SI</h1>
      </td>
    </tr>
    <tr>
      <td>
        <table class="form" align="center">
        <tr>
          <td class="header" align="center" colspan="4">Dados da conta</td>
        </tr>
        <tr>
<?php
  if (!empty($loginsi))
  {
     echo "<td colspan=\"4\">Uma conta Samba ou Unix j&aacute; existe para este usu&aacute;rio.<br>
           O mesmo login ser&aacute; conservado: <b>" . h($loginsi) . "</b>.
           <input type=\"hidden\" name=\"login\" value=\"" . h($loginsi) . "\"></td>";
  }
  else
  {
     echo "<td>Digite seu login :</td><td><input type=\"text\" name=\"login\"></td>";
  }
?>
        </tr>
        <tr>
          <td>Digite a senha :</td>
          <td><input type="password" name="pass1"></td>
          <td>Confirma :</td>
          <td><input type="password" name="pass2"></td>
        </tr>
        </table>
      </td>
    </tr>
    <tr>
      <td align="center">
        <table class="form">
        <tr>
          <td class="header" align="center" colspan="2">
            Permiss&otilde;es para as contas do sistema de informa&ccedil;&otilde;es :
          </td>
        </tr>
<?php
  for ($y = 0; $y < $count; $y++)
  {
    $tab = db_fetch_array($result, $y);
?>
        <tr>
          <td>
            <b><?php echo h($tab['name']); ?></b>
          </td>
          <td align="right">
            <select name="droits[]">
              <option value="0">no rights</option>
              <option value="1">readonly</option>
              <option value="2">read and write</option>
            </select>
          </td>
        </tr>
<?php
   }
?>
        </table>
      </td>
    </tr>
    <tr>
      <td align="center">
        <?php if (isset($_SESSION['permission']) && (int)$_SESSION['permission'] >= 2) { ?>
        <input type="submit" value="Adicionar" onclick="if (opener && opener.utilisateurs && opener.utilisateurs[opener.i]) { opener.utilisateurs[opener.i].si=1; }">
        <?php } ?>
        <input type="button" value="Fechar Janela" onclick="window.close();">
      </td>
    </tr>
    </table>
    </form>
  </body>
</html>
<?php
  $idconn = null;
?>
