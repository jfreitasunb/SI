<?php
  require("head_account.php");
  // Administracao de permissoes SI exige permissao de escrita no modulo conta_SI (91),
  // nunca apenas acesso ao modulo self-service 72.
  if (!verif_permission(91)) {
      http_response_code(403);
      die(error("Acesso negado."));
  }

  $cu = (isset($_GET['cu']) && ctype_digit((string)$_GET['cu'])) ? (int)$_GET['cu'] : 0;
  if ($cu <= 0) {
      http_response_code(400);
      die(error("Usuario invalido."));
  }

  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prec']) && $_POST['prec']=="si" )
  {
     exige_escrita();
     $alvo_login = isset($_POST['login']) ? trim((string)$_POST['login']) : '';
     if ($alvo_login === '' || strtolower($alvo_login) === 'root') {
         http_response_code(403);
         die(error("Operacao nao permitida para este usuario."));
     }
     $query="select idmodule,name from module order by name"; $query__p = array();
     $result=db_query($query, $query__p);
     $count=db_num_rows($result);
     if (isset($_POST['droits']) && is_array($_POST['droits'])) {
         $i=0;
         foreach($_POST['droits'] as $arr)
         {
           if (!in_array((string)$arr, array('0', '1', '2'), true)) { $i+=1; continue; }
           $tab=db_fetch_array($result,$i);
           if (!$tab) break;
           $query3="update permission set permission=? where login=? and idmodule=?"; $query3__p = array((int)$arr, $alvo_login, $tab['idmodule']);
           $result3=db_query($query3, $query3__p);
           $i+=1;
         }
     }
  }
?>
<html>
  <head>
    <meta charset="UTF-8">
    <link type="text/css" rel="stylesheet" href="../../global/grafic.css">
  </head>
  <body>
    <form method=POST action="modif_si.php?cu=<?php echo $cu ?>">
    <table class=big>
<?php
    $query4="select login from admin where coduser=?"; $query4__p = array($cu);
    $result4=db_query($query4, $query4__p);
    $count4=db_num_rows($result4);
    $tab4=db_fetch_array($result4,0);
    if (!$tab4) {
        http_response_code(404);
        die(error("Conta SI nao encontrada."));
    }
    echo "<input type='hidden' name='login' value='".h($tab4['login'])."'>"; 
?>
    <input type=hidden name=prec value=si>
    <tr> 
      <td class=header align=center>
        <h1>Modifica&ccedil;&atilde;o de uma conta SI</h1>
      </td> 
    </tr>
    <tr>
      <td align=center>
        <table class=form>
        <tr>
          <td class=header align=center colspan=2>
            Acesso aos m&oacute;dulo do sistema de informa&ccedil;&atilde;o :
          </td>
        </tr>
        <?php
           if (!isset($_POST['prec']))
           {
              $query="select idmodule,name from module order by name"; $query__p = array();
              $result=db_query($query, $query__p);
              $count=db_num_rows($result);
           }
            for ($y=0;$y<$count;$y++)
            {
               $tab=db_fetch_array($result,$y);
               $query2="select permission from permission where idmodule=? and login=?"; $query2__p = array($tab['idmodule'], $tab4['login']);
               $result2=db_query($query2, $query2__p);
               $count2=db_num_rows($result2);
               if ($count2!=0)
                 $tab2=db_fetch_array($result2,0);
        ?>
        <tr>
          <td>
            <b><?php echo h($tab['name']) ?></b>
          </td>
          <td align=right>
            <select name="droits[]">
<?php 
               if ( ( ($idmodule==$tab['idmodule'])&&($tab2['permission']==2)&&($tab4['login']==$_SESSION['login']) )||( ($idmodule==0)&&($_SESSION['login']=="root") ))
               {
                 ?><option value=2>read and write</option><?php
               }
               else
               {  
                 if ($_SESSION['permission']==1)
                 {
                   if ($tab2['permission']==0) echo "<option value=0 >no rights</option> ";
                   if ($tab2['permission']==1) echo "<option value=1 >no rights</option> ";
                   if ($tab2['permission']==2) echo "<option value=2 >no rights</option> "; 
                 }
                 else
                 { 
?>               
                 <option value=0 <?php if ($tab2['permission']==0) echo " selected " ?>>no rights</option>
                 <option value=1 <?php if ($tab2['permission']==1) echo " selected " ?>>readonly</option>
                 <option value=2 <?php if ($tab2['permission']==2) echo " selected " ?>>read and write</option>
<?php
               } }
?>            
            </select>
          </td>
        </tr>
        <?php
            }     
        ?>
        </table>
        <tr>
          <td align=center>
            <?php if ($_SESSION['permission']==2) { ?><input type=submit value="Modificiar"><?php } ?>
            <input type=button value="Fechar Janela" onclick="window.close();">
          </td>
        </tr> 
    </table>
    </form>
   </body>
</html>
<?php
  db_close($idconn);
?>
