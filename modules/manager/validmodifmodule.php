<?php
    require_once("head_manager.php");
    exige_post();
    exige_escrita();

    if (!isset($_POST['modid']) || !ctype_digit((string)$_POST['modid'])) {
      http_response_code(400);
      die(error("Identificador de módulo inválido."));
    }

    $modid    = (int)$_POST['modid'];
    $mod_name = isset($_POST['mod_name']) ? trim((string)$_POST['mod_name']) : '';
    $mod_url  = isset($_POST['mod_url'])  ? trim((string)$_POST['mod_url'])  : '';
    $descr    = isset($_POST['descr'])    ? trim((string)$_POST['descr'])    : '';

    $name_ok  = ($mod_name !== '' && strlen($mod_name) <= 60);
    $url_ok   = manager_valid_module_url($mod_url);
    $descr_ok = ($descr !== '' && strlen($descr) <= 300);
?>
<html>
  <head>
    <meta charset="UTF-8">
    <link type="text/css" rel="stylesheet" href="../../global/grafic.css">
  </head>
  <body>
  <form name="formuval" method="POST" action="modif_module.php?idmod=<?php echo $modid; ?>">
<?php
    echo "<input type=\"hidden\" name=\"mod_name\" value=\"".h($mod_name)."\">\n";
    echo "<input type=\"hidden\" name=\"mod_url\" value=\"".h($mod_url)."\">\n";
    echo "<input type=\"hidden\" name=\"descr\" value=\"".h($descr)."\">\n";

  $bool = true;
  $bool2 = true;
  $func_url_ok = true;
  $funcarray = array();
  $seen_names = array();

  if (isset($_POST['funcname']) && is_array($_POST['funcname']))
  {
    $i = 0;
    foreach ($_POST['funcname'] as $tab)
    {
      $fname = trim((string)$tab);
      $furl  = isset($_POST['funcurl'][$i]) ? trim((string)$_POST['funcurl'][$i]) : '';

      if ($fname === '' || $furl === '' || strlen($fname) > 60) {
        $bool = false;
      }
      if ($furl !== '' && !manager_valid_func_url($furl)) {
        $func_url_ok = false;
      }
      if ($fname !== '' && isset($seen_names[$fname])) {
        $bool2 = false;
      }
      $seen_names[$fname] = true;

      $funcarray[$i][0] = $fname;
      $funcarray[$i][1] = $furl;

      echo "<input type=\"hidden\" name=\"tabname[]\" value=\"".h($fname)."\">\n";
      echo "<input type=\"hidden\" name=\"taburl[]\" value=\"".h($furl)."\">\n";
      $i += 1;
    }
  }

  // Verifica se o nome ou diretorio ja esta sendo usado por outro modulo.
  $result3 = db_query(
    "SELECT name, url FROM module WHERE (name = ? OR url = ?) AND idmodule <> ?",
    array($mod_name, $mod_url, $modid)
  );
  $bool3 = (db_num_rows($result3) === 0);
  db_free_result($result3);
?>
    <table class="big">
    <tr>
      <td class="header" align="center">
        <h1>Confirma&ccedil;&atilde;o de modifica&ccedil;&atilde;o do m&oacute;dulo</h1>
      </td>
    </tr>
<?php
        $tudo_ok = ($name_ok && $url_ok && $descr_ok && $bool && $bool2 && $bool3 && $func_url_ok);
        if ($tudo_ok)
        {
          $mod = new c_module();
          $mod->set_module($modid, $mod_name, $mod_url, $descr, $funcarray);
          $mod->update_module();

          echo "<tr><td align=\"center\" valign=\"top\"><font color=\"#ff0000\"><b>O m&oacute;dulo foi modificado com sucesso.</b></font></td></tr>";
          echo "<tr><td align=\"center\" valign=\"top\"><b>Para alterar as permiss&otilde;es deste m&oacute;dulo, clique </b>";
?>
     <a href="#" onclick="window.open('modif_rights.php?idmod=<?php echo (int)$mod->get_idmodule(); ?>','pop1','width=600,height=600'); return false;"><b>aqui</b></a>
     </td></tr>
<?php
          echo "<tr><td align=\"center\"><b>Para voltar &agrave; p&aacute;gina principal e atualizar o menu, clique </b><a href=\"../../index.php\"><b>aqui</b></a></td></tr>";
        }
        else
        {
          echo "<tr><td align=\"center\" valign=\"top\"><font color=\"#ff0000\"><b>O m&oacute;dulo N&Atilde;O foi modificado.</b></font></td></tr>";
          if (!$name_ok || !$descr_ok) {
            echo "<tr><td align=\"center\" valign=\"top\"><b>Informe um nome (m&aacute;x. 60 caracteres) e uma descri&ccedil;&atilde;o (m&aacute;x. 300 caracteres) v&aacute;lidos.</b></td></tr>";
          }
          if (!$url_ok) {
            echo "<tr><td align=\"center\" valign=\"top\"><b>O diret&oacute;rio do m&oacute;dulo &eacute; inv&aacute;lido. Use apenas letras, n&uacute;meros, h&iacute;fen ou sublinhado.</b></td></tr>";
          }
          if (!$bool3) {
            echo "<tr><td align=\"center\" valign=\"top\"><b>O nome ou o diret&oacute;rio deste m&oacute;dulo j&aacute; est&aacute; sendo utilizado por outro m&oacute;dulo. Escolha outro, por favor.</b></td></tr>";
          }
          if (!$bool2) {
            echo "<tr><td align=\"center\" valign=\"top\"><b>Existem fun&ccedil;&otilde;es com o mesmo nome neste m&oacute;dulo. Escolha nomes distintos, por favor.</b></td></tr>";
          }
          if (!$bool) {
            echo "<tr><td align=\"center\" valign=\"top\"><b>Um ou mais campos de fun&ccedil;&atilde;o est&atilde;o vazios ou excedem 60 caracteres. Tente novamente.</b></td></tr>";
          }
          if (!$func_url_ok) {
            echo "<tr><td align=\"center\" valign=\"top\"><b>Uma ou mais URLs de fun&ccedil;&atilde;o s&atilde;o inv&aacute;lidas.</b></td></tr>";
          }
          echo "<tr><td align=\"center\"><b>Para voltar para o formul&aacute;rio de modifica&ccedil;&atilde;o <a href=\"#\" onclick=\"document.forms['formuval'].submit(); return false;\">clique aqui</a>.</b></td></tr>";
        }
?>
   <tr><td align="center">
          <b>Selecione outro m&oacute;dulo para modific&aacute;-lo :</b>
          <select onchange="if (this.value !== '') { document.location.href='modif_module.php?idmod='+encodeURIComponent(this.value); }">
            <option value="">Selecionar um m&oacute;dulo</option>
<?php
             $result7 = db_query("SELECT idmodule, name FROM module ORDER BY name");
             $count7 = db_num_rows($result7);
             for ($i = 0; $i < $count7; $i++)
             {
               $array = db_fetch_array($result7, $i);
               echo "<option value=\"".(int)$array['idmodule']."\">".h($array['name'])."</option>";
             }
             db_free_result($result7);
?>
          </select>
     </td></tr>
    </table>
  </form>
  </body>
</html>
<?php
   db_close($idconn);
?>
