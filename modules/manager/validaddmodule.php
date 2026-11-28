<?php
  require_once("head_manager.php");
  exige_post();
  exige_escrita();

  $mod_name = isset($_POST['mod_name']) ? trim((string)$_POST['mod_name']) : '';
  $mod_url  = isset($_POST['mod_url'])  ? trim((string)$_POST['mod_url'])  : '';
  $descr    = isset($_POST['descr'])    ? trim((string)$_POST['descr'])    : '';
  $nbadd    = isset($_POST['nbadd'])    ? max(0, min(20, (int)$_POST['nbadd'])) : 0;

  $name_ok  = ($mod_name !== '' && strlen($mod_name) <= 60);
  $url_ok   = manager_valid_module_url($mod_url);
  $descr_ok = ($descr !== '' && strlen($descr) <= 300);

  // Testa se o modulo ja existe no banco.
  $result = db_query(
    "SELECT idmodule FROM module WHERE name = ? OR url = ?",
    array($mod_name, $mod_url)
  );
  $count = db_num_rows($result);
  db_free_result($result);
?>
<html>
  <head>
    <meta charset="UTF-8">
    <link type="text/css" rel="stylesheet" href="../../global/grafic.css">
  </head>
  <body>

  <form method="POST" action="add_module.php" name="formuval">

    <table class="big">
    <tr>
      <td align="center" class="header">
        <h1>Confirma&ccedil;&atilde;o de adi&ccedil;&atilde;o de um m&oacute;dulo</h1>
      </td>
    </tr>
    <tr>
      <td align="center">
        <br>
        <table class="form">
        <tr>
          <td colspan="4" class="header" align="center">
            <h2>Dados informados :</h2>
          </td>
        </tr>
        <tr>
          <td><b>M&oacute;dulo :</b></td>
          <td colspan="3"><?php echo h($mod_name); ?></td>
        </tr>
        <tr>
          <td><b>Url :</b></td>
          <td colspan="3"><?php echo h($mod_url); ?></td>
        </tr>
        <tr>
          <td>
            <b> Descri&ccedil;&atilde;o do m&oacute;dulo :</b>
          </td>
        </tr>
        <tr>
          <td colspan="4">
            <?php echo h($descr); ?>
          </td>
        </tr>
<?php
  // Constroi a lista de funcoes informadas.
  $pair = 0;
  $impair = 0;
  $bool = true;
  $func_url_ok = true;
  $array = array();
  $seen_names = array();

  for ($i = 1; $i <= $nbadd; $i++)
  {
    if ($i % 2 == 0)
    {
      $fname = isset($_POST['nameo'][$impair]) ? trim((string)$_POST['nameo'][$impair]) : '';
      $furl  = isset($_POST['urlo'][$impair])  ? trim((string)$_POST['urlo'][$impair])  : '';
      $impair++;
    }
    else
    {
      $fname = isset($_POST['name'][$pair]) ? trim((string)$_POST['name'][$pair]) : '';
      $furl  = isset($_POST['url'][$pair])  ? trim((string)$_POST['url'][$pair])  : '';
      $pair++;
    }

    $array[$i - 1][0] = $fname;
    $array[$i - 1][1] = $furl;

    if ($fname === '' || $furl === '' || strlen($fname) > 60) {
      $bool = false;
    }
    if ($furl !== '' && !manager_valid_func_url($furl)) {
      $func_url_ok = false;
    }
    if ($fname !== '' && isset($seen_names[$fname])) {
      $bool = false;
    }
    $seen_names[$fname] = true;
?>
        <tr>
          <td>
            <b>Nome da fun&ccedil;&atilde;o <?php echo $i; ?> :</b>
          </td>
          <td><?php echo h($fname); ?></td>
          <td> ---&gt; </td>
          <td><?php echo h($furl); ?></td>
        </tr>
<?php
    echo "<input type=\"hidden\" name=\"tabname[]\" value=\"".h($fname)."\">\n";
    echo "<input type=\"hidden\" name=\"taburl[]\" value=\"".h($furl)."\">\n";
  }
?>
        </table>
      </td>
    </tr>
    <tr>
      <td>
        <br>
      </td>
    </tr>
<?php
  if ($name_ok && $url_ok && $descr_ok && $bool && $func_url_ok && $count === 0)
  {
     $add = new c_module();
     $add->set_module(0, $mod_name, $mod_url, $descr, $array);
     $add->create_module();
     $new_id = (int)$add->get_idmodule();
     echo "<tr><td align=\"center\" valign=\"top\"><font color=\"#ff0000\"><b>O m&oacute;dulo foi corretamente inserido no sistema.</b></font></td></tr>";
     echo "<tr><td align=\"center\" valign=\"top\">Por enquanto, o usu&aacute;rio root &eacute; o &uacute;nico a ter acesso a este m&oacute;dulo.<br>";
     echo "Para alterar as permiss&otilde;es de acesso a este m&oacute;dulo, clique ";
?>
     <a href="#" onclick="window.open('modif_rights.php?idmod=<?php echo $new_id; ?>','pop1','width=600,height=600'); return false;">aqui</a>
     </td></tr>
<?php
     echo "<tr><td align=\"center\">O arquivo header foi criado no diret&oacute;rio ".h($mod_url)." com sucesso. Este arquivo permite o gerenciamento da seguran&ccedil;a e da conex&atilde;o com o banco de dados. A fim de integrar o m&oacute;dulo ao sistema, este arquivo deve ser inclu&iacute;do em cada p&aacute;gina vis&iacute;vel no site do sistema (atrav&eacute;s do comando PHP require_once()), com exce&ccedil;&atilde;o das bibliotecas de fun&ccedil;&otilde;es e de classes.</td></tr>";
     echo "<tr><td align=\"center\">Para adicionar outro m&oacute;dulo, clique <a href=\"add_module.php\">aqui</a></td></tr>";
     echo "<tr><td align=\"center\">Para modificar este m&oacute;dulo, clique <a href=\"modif_module.php?idmod=".$new_id."\">aqui</a></td></tr>";
     echo "<tr><td align=\"center\">Para voltar &agrave; P&aacute;gina principal e atualizar o menu, clique <a href=\"../../index.php\">aqui</a></td></tr>";
  }
  else
  {
    echo "<input type=\"hidden\" name=\"mod_name\" value=\"".h($mod_name)."\">\n";
    echo "<input type=\"hidden\" name=\"mod_url\" value=\"".h($mod_url)."\">\n";
    echo "<input type=\"hidden\" name=\"descr\" value=\"".h($descr)."\">\n";
    echo "<input type=\"hidden\" name=\"nbadd\" value=\"".$nbadd."\">\n";
    echo "<tr><td align=\"center\" valign=\"top\"><font color=\"#ff0000\"><b>Erro : A inser&ccedil;&atilde;o do m&oacute;dulo N&Atilde;O foi efetuada.</b></font></td></tr>";
    if (!$name_ok || !$descr_ok)
      echo "<tr><td align=\"center\" valign=\"top\">Informe um nome (m&aacute;x. 60 caracteres) e uma descri&ccedil;&atilde;o (m&aacute;x. 300 caracteres) v&aacute;lidos.</td></tr>";
    if (!$url_ok)
      echo "<tr><td align=\"center\" valign=\"top\">O diret&oacute;rio do m&oacute;dulo &eacute; inv&aacute;lido. Use apenas letras, n&uacute;meros, h&iacute;fen ou sublinhado.</td></tr>";
    if ($count !== 0)
      echo "<tr><td align=\"center\" valign=\"top\">Este m&oacute;dulo n&atilde;o pode ser inserido porque seu nome ou seu diret&oacute;rio j&aacute; existe.</td></tr>";
    if (!$bool)
      echo "<tr><td align=\"center\" valign=\"top\">Este m&oacute;dulo n&atilde;o pode ser inserido porque duas de suas fun&ccedil;&otilde;es t&ecirc;m o mesmo nome ou campos obrigat&oacute;rios est&atilde;o vazios.</td></tr>";
    if (!$func_url_ok)
      echo "<tr><td align=\"center\" valign=\"top\">Uma ou mais URLs de fun&ccedil;&atilde;o s&atilde;o inv&aacute;lidas.</td></tr>";
    echo "<tr><td align=\"center\" valign=\"top\"><b><a href=\"#\" onclick=\"document.forms['formuval'].submit(); return false;\">Tente novamente, por favor.</a></b></td></tr>";
  }
  db_close($idconn);
?>
     </table>
  </form>
  </body>
</html>
