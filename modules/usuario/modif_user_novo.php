<?php
  require("head_user.php");

  function modif_user_split_date($date)
  {
      $s = trim((string)$date);
      if ($s === '') {
          return array('', '', '');
      }
      $parts = explode('-', $s);
      if (count($parts) < 3) {
          return array('', '', '');
      }
      return array($parts[0], $parts[1], $parts[2]);
  }

  // Carrega todos os dados em consultas em lote (evita milhares de queries N+1
  // e erros de tipo no PostgreSQL quando matricul/orientateur estao vazios).
  $result = db_query("SELECT * FROM users WHERE name <> 'root' ORDER BY name, firstname");
  $users_rows = db_fetch_all($result);
  db_free_result($result);
  $nb_enreg = count($users_rows);

  $usersById = array();
  foreach ($users_rows as $u) {
      $usersById[(int)$u['coduser']] = trim((string)$u['name'] . ' ' . (string)$u['firstname']);
  }

  $mailsByUser = array();
  $res_mails = db_query("SELECT coduser, mail FROM mail");
  foreach (db_fetch_all($res_mails) as $r) {
      $cu = (int)$r['coduser'];
      if (!isset($mailsByUser[$cu])) {
          $mailsByUser[$cu] = array();
      }
      $mailsByUser[$cu][] = (string)$r['mail'];
  }
  db_free_result($res_mails);

  $foncByUser = array();
  $res_fonc = db_query("SELECT * FROM fonctionnaire");
  foreach (db_fetch_all($res_fonc) as $r) {
      $foncByUser[(int)$r['coduser']] = $r;
  }
  db_free_result($res_fonc);

  $profsByUser = array();
  $res_profs = db_query("SELECT * FROM profs");
  foreach (db_fetch_all($res_profs) as $r) {
      $profsByUser[(int)$r['coduser']] = $r;
  }
  db_free_result($res_profs);

  $credByUser = array();
  $res_cred = db_query("SELECT coduser, date_fin, orientacao FROM orientateur");
  foreach (db_fetch_all($res_cred) as $r) {
      $cu = (int)$r['coduser'];
      if (!isset($credByUser[$cu])) {
          $credByUser[$cu] = $r;
      }
  }
  db_free_result($res_cred);

  $studentByMatricul = array();
  $studentByUser = array();
  $res_std = db_query("SELECT * FROM student");
  foreach (db_fetch_all($res_std) as $r) {
      if (isset($r['matricul']) && (string)$r['matricul'] !== '') {
          $studentByMatricul[(string)$r['matricul']] = $r;
      }
      $cu = (int)$r['coduser'];
      if (!isset($studentByUser[$cu])) {
          $studentByUser[$cu] = $r;
      }
  }
  db_free_result($res_std);

  $visitorByUser = array();
  $res_vis = db_query("SELECT DISTINCT ON (coduser) * FROM visitor ORDER BY coduser, date_begin DESC NULLS LAST");
  foreach (db_fetch_all($res_vis) as $r) {
      $visitorByUser[(int)$r['coduser']] = $r;
  }
  db_free_result($res_vis);

  $selected_us = isset($_GET['US']) ? (string)$_GET['US'] : '';
  $js_init = array();
  $options_html = array();

  for ($i = 0; $i < $nb_enreg; $i++)
  {
      $tab = $users_rows[$i];
      $cu = (int)$tab['coduser'];

      // Valores padrao zerados a cada iteracao para nunca vazar dados do usuario anterior.
      $status_usuario    = '';
      $tipo_contrato     = '';
      $data_de_entrada   = '';
      $ano2              = '';
      $mes2              = '';
      $dia2              = '';
      $especialidade     = '';
      $funcional         = '';
      $prof_orientador   = '0';
      $prof_orientador2  = 'indefinido';
      $bolsista          = '';
      $situacao          = '';
      $fim_credencia_dia = 0;
      $fim_credencia_mes = 0;
      $fim_credencia_ano = 0;
      $orientacao        = 'nulo';

      $tabela = isset($tab['tipo_users']) ? trim((string)$tab['tipo_users']) : '';
      if ($tabela === 'professor' || $tabela === 'administrativo') {
          $tabela = 'fonctionnaire';
      }

      if ($tabela === 'fonctionnaire' && isset($foncByUser[$cu]))
      {
          $status1 = $foncByUser[$cu];
          $data_de_entrada = (string)$status1['contract_date'];
          list($ano2, $mes2, $dia2) = modif_user_split_date($status1['contract_end']);
          $status_usuario = (string)$status1['statut'];
          $prof_orientador = '0';
          $prof_orientador2 = 'indefinido';
          $tipo_contrato = (string)$status1['contract_type'];

          if ($status_usuario === 'professor' || $status_usuario === 'Professor')
          {
              if (isset($profsByUser[$cu])) {
                  $sql1_array    = $profsByUser[$cu];
                  $especialidade = (string)$sql1_array['area_atuacao'];
                  $funcional     = (string)$sql1_array['niveau_fonctionnel'];
                  $bolsista      = (string)$sql1_array['bolsista'];
                  $situacao      = (string)$sql1_array['situacao'];
              }
              if (isset($credByUser[$cu])) {
                  $cred_array = $credByUser[$cu];
                  list($fim_credencia_ano, $fim_credencia_mes, $fim_credencia_dia) = modif_user_split_date($cred_array['date_fin']);
                  $orientacao = (string)$cred_array['orientacao'];
              }
          }
          else
          {
              $especialidade = "esp. indefinido";
              $funcional     = "indeterminado";
              $bolsista      = "sem bolsa";
              $situacao      = 'indefinido';
          }
      }
      elseif ($tabela === 'student')
      {
          $matKey = isset($tab['matricul']) ? trim((string)$tab['matricul']) : '';
          $status1 = null;
          if ($matKey !== '' && isset($studentByMatricul[$matKey])) {
              $status1 = $studentByMatricul[$matKey];
          } elseif (isset($studentByUser[$cu])) {
              $status1 = $studentByUser[$cu];
          }

          $status_usuario = 'Aluno';
          $funcional = 'Indeterminado';
          if ($status1 !== null) {
              $data_de_entrada = (string)$status1['coming_date'];
              list($ano2, $mes2, $dia2) = modif_user_split_date($status1['depart_date1']);
              $tipo_contrato   = (string)$status1['formation'];
              $especialidade   = (string)$status1['speciality'];
              $prof_orientador = trim((string)$status1['orientateur']);
              $bolsista        = (string)$status1['bolsista'];
              $situacao        = (string)$status1['status'];

              if ($prof_orientador === '' || $prof_orientador === '0') {
                  $prof_orientador = '0';
                  $prof_orientador2 = 'indefinido';
              } elseif (ctype_digit($prof_orientador) && isset($usersById[(int)$prof_orientador])) {
                  $prof_orientador2 = $usersById[(int)$prof_orientador];
              } elseif (ctype_digit($prof_orientador)) {
                  $prof_orientador2 = 'indefinido';
              } else {
                  $prof_orientador2 = $prof_orientador;
              }
          }
      }
      elseif ($tabela === 'visitor')
      {
          $status_usuario   = 'Visitante';
          $funcional        = 'Indeterminado';
          $prof_orientador  = '0';
          $prof_orientador2 = 'indefinido';
          $bolsista         = 'sem bolsa';
          $situacao         = 'indefinido';
          if (isset($visitorByUser[$cu])) {
              $status1         = $visitorByUser[$cu];
              $especialidade   = (string)$status1['area_atuacao'];
              $tipo_contrato   = (string)$status1['tipo_visitor'];
              $data_de_entrada = (string)$status1['date_begin'];
              list($ano2, $mes2, $dia2) = modif_user_split_date($status1['date_end']);
          }
      }

      $mail_user = isset($mailsByUser[$cu]) ? $mailsByUser[$cu] : array();
      $m0 = isset($mail_user[0]) ? $mail_user[0] : '';
      $m1 = isset($mail_user[1]) ? $mail_user[1] : '';
      $m2 = isset($mail_user[2]) ? $mail_user[2] : '';
      $m3 = isset($mail_user[3]) ? $mail_user[3] : '';

      $nome      = (string)$tab['name'];
      $sobrenome = (string)$tab['firstname'];
      $cidade    = (string)$tab['city'];
      $endereco  = (string)$tab['adresse'];

      $param = implode(',', array(
          js_str($tab['coduser']),
          js_str($nome),
          js_str($sobrenome),
          js_str($tab['matricul']),
          js_str($tab['cpf']),
          js_str($tab['identity']),
          js_str($tab['phone_work']),
          js_str($tab['phone_home']),
          js_str($endereco),
          js_str($tab['cp']),
          js_str($cidade),
          js_str($m0),
          js_str($m1),
          js_str($m2),
          js_str($m3),
          js_str($status_usuario),
          js_str($tipo_contrato),
          js_str($data_de_entrada),
          js_str($dia2),
          js_str($mes2),
          js_str($ano2),
          js_str($especialidade),
          js_str($funcional),
          js_str($prof_orientador),
          js_str($prof_orientador2),
          js_str($bolsista),
          js_str($situacao),
          js_str($fim_credencia_dia),
          js_str($fim_credencia_mes),
          js_str($fim_credencia_ano),
          js_str($orientacao),
      ));
      $param = str_replace(array("\n", "\r"), ' ', $param);
      $js_init[] = "utilisateurs[" . $i . "] = new users(" . $param . ");";

      $opt = "<option value='" . h($tab['coduser']) . "'";
      if ($selected_us !== '' && $selected_us == (string)$tab['coduser']) {
          $opt .= " selected";
      }
      $opt .= ">" . h($nome) . " " . h($sobrenome) . "--" . h($tab['matricul']) . "</option>";
      $options_html[] = $opt;
  }
?>
<!DOCTYPE html>
<html lang="pt-BR">
  <head>
    <meta charset="UTF-8">
    <link type="text/css" rel="stylesheet" href="../../global/grafic.css">
    <script language="javascript" src="navig_js.js"></script>
    <script language="javascript" src="formu.js"></script>
    <script language="javascript">
      var utilisateurs = new Array();
      var i = 0;
    </script>
  </head>
  <body>
  <form name="utilisateur" action="add_user2.php" method="POST">
  <table class="big">
    <tr>
      <td class="header" align="center">
        <h1>Modifica&ccedil;&atilde;o de Dados do Usu&aacute;rio</h1>
      </td>
    </tr>
    <tr>
      <td>
        <table align="center" class="form">
        <tr>
          <td class="header" align="center" colspan="2">Selecione um usu&aacute;rio</td>
        </tr>
        <tr>
          <td>
            <select name="user" onchange="enregistrement(utilisateurs,this.selectedIndex,nb_enreg);">
              <?php echo implode("\n              ", $options_html); ?>
            </select>
          </td>
        </tr>
        </table>
      </td>
    </tr>
    <tr>
      <td colspan="2" align="center">
        <table class="form">
        <tr>
          <td colspan="4" class="header" align="center">
            Dados Pessoais :
          </td>
        </tr>
        <tr>
          <td> Nome : </td>
          <td>
            <input type="text" name="name" maxlength="60" onblur="this.value=prem_lettre_majuscule(this.value)">
            <input type="hidden" name="coduser">
          </td>
          <td>Sobrenome :</td>
          <td>
            <input type="text" name="firstname" maxlength="60" onblur="this.value=prem_lettre_majuscule(this.value)">
          </td>
        </tr>
        <tr>
           <td>Endere&ccedil;o :</td>
           <td colspan="3">
             <input type="text" name="adresse" maxlength="100">
           </td>
         </tr>
         <tr>
           <td>C&oacute;digo Postal :</td>
           <td>
             <input type="text" name="cp" maxlength="10" onkeypress="return verif_touche(event);">
           </td>
           <td>Bairro :</td>
           <td>
             <input type="text" name="city" maxlength="20" onblur="this.value=prem_lettre_majuscule(this.value)">
           </td>
         </tr>
         <tr><td colspan="4"><hr></td></tr>
         <tr>
           <td>Telefone Residencial :</td>
           <td>
             <input type="text" name="phone_home" maxlength="15" onkeypress="return verif_touche(event);">
           </td>
           <td>Telefone Comercial :</td>
           <td>
             <input type="text" name="phone_work" maxlength="15" onkeypress="return verif_touche(event);">
           </td>
         </tr>
         <tr><td colspan="4"><hr></td></tr>
         <tr>
           <td colspan="1">Endere&ccedil;o eletr&ocirc;nico : </td>
           <td colspan="3">
             <input type="text" name="mail1" size="20" maxlength="300">
             Endere&ccedil;o eletr&ocirc;nico : <input type="text" name="mail2" size="20" maxlength="300">
           </td>
         </tr>
         <tr>
           <td colspan="1">Endere&ccedil;o eletr&ocirc;nico : </td>
           <td colspan="3">
             <input type="text" name="mail3" size="20" maxlength="300">
             Endere&ccedil;o eletr&ocirc;nico : <input type="text" name="mail4" size="20" maxlength="300">
           </td>
         </tr>
         <tr><td colspan="4"><hr></td></tr>
         <tr>
            <td>N&uacute;mero de matr&iacute;cula :</td>
            <td>
              <input type="text" name="matricul" maxlength="15" onkeypress="return verif_matricul(event);" onblur="if(this.value.length<6){alert('O Campo deve ter no minimo 6 caracteres.');this.focus();}">
            </td>
            <td>N&uacute;mero de CPF :</td>
            <td>
              <input type="text" name="cpf" maxlength="14" onkeypress="return verif_touche(event);" onkeyup="if(event.keyCode!=8 && event.keyCode!=13){this.value = saisie_cpf(this.value);}" onfocus="if(document.utilisateur.matricul.value.length<6){document.utilisateur.matricul.focus();}">
            </td>
          </tr>
          <tr>
            <td>N&uacute;mero de identidade:</td>
            <td>
              <input type="text" name="identity" maxlength="40">
            </td>
            <td colspan="2"></td>
          </tr>
         </table>
      </td>
    </tr>

    <tr>
      <td align="center">
        <table class="form">
        <tr>
          <td colspan="8" class="header" align="center">Dados profissionais:</td>
        </tr>
        <tr>
          <td>Status :</td>
          <td><input name="status_usuario" readonly></td>
          <td>
            <select name="status_usuario1">
              <option selected value="nao_modifica">n&atilde;o altera</option>
              <option value="visitor">Visitante</option>
              <option value="student">Aluno</option>
              <option value="administrativo">Administrativo</option>
              <option value="professor">Professor</option>
            </select>
          </td>
          <td>Data de Admiss&atilde;o :</td>
          <td><input name="data_de_entrada" readonly size="10"></td>
          <td>
            Nova admiss&atilde;o:
            <input name="dia_novo" size="1" maxlength="2">/<input name="mes_novo" size="1" maxlength="2">/<input name="ano_novo" size="3" maxlength="4">
          </td>
        </tr>

        <tr>
          <td>Tipo Contratual :</td>
          <td><input name="tipo_contrato1" readonly></td>
          <td>
            <select name="tipo_contrato">
              <option selected value="nao_modifica">n&atilde;o altera</option>
              <?php
              $res_tipo_cont = db_query("SELECT * FROM users_tipo_contrato order by descricao");
              while ($reg_tipo_cont = db_fetch_row($res_tipo_cont)) {
                  echo "<option value='".h($reg_tipo_cont[0])."'>".htmlspecialchars((string)$reg_tipo_cont[1], ENT_QUOTES, 'UTF-8', false)."</option>";
              }
              ?>
            </select>
          </td>
          <td>Data de encerramento :</td>
          <td colspan="2">
            <input name="dia_dois" size="1" maxlength="2">/<input name="mes_dois" size="1" maxlength="2">/<input name="ano_dois" size="3" maxlength="4">
          </td>
        </tr>

        <tr>
          <td>N&iacute;vel :</td>
          <td><input name="funcional1" readonly></td>
          <td>
            <select name="funcional">
              <option selected value="nao_modifica">n&atilde;o altera</option>
              <?php
              $res_nivel = db_query("SELECT * FROM users_nivel_funcional order by descricao");
              while ($reg_nivel = db_fetch_row($res_nivel)) {
                  echo "<option value='".h($reg_nivel[0])."'>".h($reg_nivel[1])."</option>";
              }
              ?>
            </select>
          </td>
          <td>Credenciado para orientar at&eacute; </td>
          <td>
            <input name="fim_credencia_dia" size="2" maxlength="2">/<input name="fim_credencia_mes" size="1" maxlength="2">/<input name="fim_credencia_ano" size="3" maxlength="4">
            <input name="orientacao" readonly size="6">
          </td>
          <td>
            <select name="credencia_nivel">
              <option selected value="nao_modifica">n&atilde;o altera</option>
              <option value="nulo">N&atilde;o credenciado</option>
              <option value="ambos">Mestrado e doutorado</option>
              <option value="mestrado">Mestrado</option>
              <option value="doutorado">Doutorado</option>
            </select>
          </td>
        </tr>

        <tr>
          <td>Professor Orientador :</td>
          <td><input name="prof_orientador2" readonly></td>
          <td>
            <select name="prof_orientador">
              <option value="0">indefinido</option>
              <option selected value="nao_modifica">n&atilde;o altera</option>
              <?php
              $res = db_query("SELECT pf.coduser, us.name, us.firstname FROM profs pf, users us WHERE pf.orientateur='true' AND pf.coduser=us.coduser ORDER BY us.name");
              while ($registro = db_fetch_row($res)) {
                  $cod = $registro[0];
                  $sobrenome_parts = explode(" ", trim((string)$registro[2]));
                  $sobrenome2 = $sobrenome_parts[count($sobrenome_parts) - 1];
                  $titulo = $registro[1] . " " . $sobrenome2;
                  echo "<option value='".h($cod)."'>".h($titulo)."</option>";
              }
              ?>
            </select>
          </td>
          <td>Especialidade :</td>
          <td><input name="especialidade1" readonly></td>
          <td>
            <select name="especialidade">
              <option selected value="nao_modifica">n&atilde;o altera</option>
              <option value="esp. indefinido">Sem Especialidade</option>
              <option value="algebra">&Aacute;lgebra</option>
              <option value="teoria dos numeros">Teoria dos N&uacute;meros</option>
              <option value="analise">An&aacute;lise</option>
              <option value="geometria">Geometria</option>
              <option value="fisica matematica">F&iacute;sica Matem&aacute;tica</option>
              <option value="computacao">Teoria da Computa&ccedil;&atilde;o</option>
              <option value="probabilidade">Probabilidade</option>
              <option value="historia matematica">Hist&oacute;ria da Matem&aacute;tica</option>
              <option value="sistemas dinamicos">Sistemas Din&acirc;micos</option>
              <option value="mecanica">Mec&acirc;nica</option>
            </select>
          </td>
        </tr>

        <tr>
          <td>Bolsista :</td>
          <td><input name="bolsista1" readonly></td>
          <td>
            <select name="bolsista">
              <option selected value="nao_modifica">n&atilde;o altera</option>
              <?php
              $res_bolsas = db_query("SELECT * FROM users_bolsas order by descricao");
              while ($reg_bolsas = db_fetch_row($res_bolsas)) {
                  echo "<option value='".h($reg_bolsas[0])."'>".htmlspecialchars((string)$reg_bolsas[1], ENT_QUOTES, 'UTF-8', false)."</option>";
              }
              ?>
            </select>
          </td>
          <td>Situa&ccedil;&atilde;o :</td>
          <td><input name="situacao1" readonly></td>
          <td>
            <select name="situacao">
              <option value="nao_modifica" selected>N&atilde;o altera</option>
              <option value="ativo">Matriculado</option>
              <option value="aposentado">professor aposentado</option>
              <option value="redistribuido">professor redistribuido</option>
              <option value="titulado">Titulado</option>
              <option value="desligado">Desligado</option>
              <option value="abandonou">Abandonou o curso</option>
            </select>
          </td>
        </tr>
        </table>
      </td>
    </tr>

    <tr>
      <td align="center">
        <input type="hidden" name="modificacao" value="sim">
        <input type="hidden" name="prof_orientador1">
        <input type="submit" value="Modificar">
      </td>
    </tr>
  </table>
  </form>

  <script language="javascript">
    <?php echo implode("\n    ", $js_init); ?>

    var nb_enreg = <?php echo (int)($nb_enreg - 1); ?>;
    if (nb_enreg >= 0) {
      var sel = document.utilisateur.user;
      i = (sel && sel.selectedIndex >= 0) ? sel.selectedIndex : 0;
      enregistrement(utilisateurs, i, nb_enreg);
    }
  </script>
  </body>
</html>
<?php
  $idconn = null;
?>
