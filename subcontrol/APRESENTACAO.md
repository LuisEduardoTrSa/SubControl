# SubControl — Guia de apresentação

Sistema web acadêmico de gerenciamento de assinaturas.
Disciplina Desenvolvimento Web · CEUB · Prof. Valdemir S. Silva

Integrantes: Davi Moraes Nagashima, João Pedro Ferreira de Araújo, Luís Eduardo Santos Trindade e Natan Davis de Araújo Freitas.

Tecnologias: HTML, CSS, JavaScript, PHP 8 (procedural, com PDO) e MySQL. Sem frameworks e sem XAMPP.

---

## 1. Como instalar e rodar

**Requisitos:** PHP 8 com a extensão `pdo_mysql` ativa e MySQL (ou MariaDB).

1. **Conferir o PHP.** No terminal, rode `php -v` (deve mostrar a versão 8) e `php -m` (a lista deve ter `pdo_mysql`).
   Se `pdo_mysql` não aparecer, abra a pasta do PHP, copie `php.ini-development` para `php.ini` e tire o `;` do começo das linhas `extension_dir = "ext"` e `extension=pdo_mysql`.

2. **Importar o banco**, na pasta do projeto:
   - No CMD ou no Git Bash: `mysql -u root -p < banco.sql`
   - No PowerShell: `mysql -u root -p --default-character-set=utf8mb4 -e "source banco.sql"`
   - Ou abra o `banco.sql` no MySQL Workbench, DBeaver ou HeidiSQL e execute o script inteiro.

   O script apaga e recria as tabelas. Rodar de novo "zera" a demonstração.

3. **Ajustar a conexão**, se precisar. No topo do `conexao.php` ficam as variáveis `$host`, `$banco`, `$usuario` e `$senha`. O padrão é `root` sem senha.

4. **Iniciar o servidor** na pasta do projeto:
   ```
   php -S localhost:8000
   ```

5. **Acessar** `http://localhost:8000`.

**Login de teste:** `teste@subcontrol.com` / `123456`

**Valores esperados com o banco recém-importado:**
- **Dashboard:** 6 assinaturas ativas, gasto mensal de R$ 150,01 e projeção anual de R$ 1.800,07.
- **Alertas:** 3 (Amazon Prime vence hoje, Duolingo em 2 dias e Netflix em 5 dias).

As datas de exemplo usam `CURDATE()`, então os alertas existem em qualquer dia em que o banco for importado.

---

## 2. Onde cada requisito está implementado

### Requisitos funcionais

| Código | Requisito | Arquivo | Trecho que implementa |
|---|---|---|---|
| RF01 | Criar conta | `cadastro.php` | Validação no topo + `INSERT INTO usuarios` com `password_hash` |
| RF02 | Autenticar usuário | `login.php` | `SELECT ... WHERE email = ?` + `password_verify` + `$_SESSION` |
| RF03 | Gerenciar perfil | `perfil.php` | Formulário "Informações pessoais" (`acao = dados`) e "Alterar senha" (`acao = senha`) |
| RF04 | Cadastrar assinatura | `nova_assinatura.php` | Validação PHP + `INSERT INTO assinaturas` com o `usuario_id` da sessão |
| RF05 | Consultar assinaturas | `assinaturas.php` | Consulta com `JOIN categorias` e o `foreach` que monta a lista |
| RF06 | Editar assinatura | `editar_assinatura.php` | `SELECT` por id + usuário, formulário preenchido e `UPDATE` |
| RF07 | Excluir assinatura | `excluir_assinatura.php` | `DELETE` por POST, após o `confirmarExclusao()` do JS |
| RF08 | Pesquisar e filtrar | `assinaturas.php` | Formulário GET; a consulta ganha `AND servico LIKE ?`, `AND categoria_id = ?` e `AND status = ?` |
| RF09 | Alterar status | `editar_assinatura.php` | Select "Status" (`$opcoes_status`) gravado no `UPDATE` |
| RF10 | Visualizar dashboard | `dashboard.php` | Cards, próxima renovação e gastos por categoria |
| RF11 | Consultar gastos | `dashboard.php` | `foreach` que soma `custoMensal()` → gasto mensal × 12 = projeção anual |
| RF12 | Visualizar alertas | `alertas.php` + `partes/topo.php` | Lista de alertas e contador do sino |
| RF13 | Encerrar sessão | `logout.php` | `$_SESSION = []` + `session_destroy()` |

### Regras de negócio

| Código | Regra | No JavaScript (`js/script.js`) | No PHP / banco |
|---|---|---|---|
| RN01 | E-mail válido e único | `emailValido()` em `validarCadastro()` | `cadastro.php`: `filter_var(..., FILTER_VALIDATE_EMAIL)` + `SELECT id FROM usuarios WHERE email = ?`; `banco.sql`: `email ... UNIQUE` |
| RN02 | Senha = confirmação | `validarCadastro()` e `validarSenha()` | `cadastro.php` e `perfil.php`: `$senha_digitada !== $confirmacao` |
| RN03 | Campos obrigatórios | `validarAssinatura()` | `nova_assinatura.php` e `editar_assinatura.php`: um `if` para cada campo |
| RN04 | Valor numérico > 0 | `validarAssinatura()`: `!(valor > 0)` | `is_numeric($valor)` e `$valor <= 0`; `banco.sql`: `DECIMAL(10,2)` |
| RN05 | Categoria existente | Select carregado do banco | `SELECT id FROM categorias WHERE id = ?`; `banco.sql`: `FOREIGN KEY (categoria_id)` |
| RN06 | Periodicidade obrigatória | `validarAssinatura()` | `isset($periodicidades[$periodicidade])`; `banco.sql`: `ENUM` |
| RN07 | Status ativa/suspensa/cancelada | — | `editar_assinatura.php`: `isset($opcoes_status[$status])`; `banco.sql`: `ENUM` |
| RN08 | Alertas: ativas, de hoje a +7 dias | — | `alertas.php` e `partes/topo.php`: `status = 'ativa' AND data_renovacao BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY` |
| RN09 | Cálculo de gastos (só ativas) | `custoMensal()` e `calcularCustos()` | `funcoes.php`: `custoMensal()`; `dashboard.php`: soma das ativas × 12 |
| RN10 | Privacidade | — | Toda consulta de assinaturas usa `usuario_id = ?` com `$_SESSION['usuario_id']` (lista, editar, update, delete, dashboard, alertas e sino) |
| RN11 | Excluída sai da lista | — | `excluir_assinatura.php`: `DELETE` real (não é só "esconder") |
| RN12 | Data de renovação válida | `validarAssinatura()` + `<input type="date">` | `checkdate(mês, dia, ano)` em `nova_assinatura.php` e `editar_assinatura.php` |

### Requisitos não funcionais com código próprio

| Código | Como foi atendido |
|---|---|
| RNF01 Segurança | `verifica_login.php` no topo de todas as páginas internas; senhas com hash; prepared statements; `htmlspecialchars` |
| RNF03 Responsividade | `css/style.css`, seção "Responsivo": abaixo de 768px o menu vira barra no topo e os cards empilham |
| RNF07 Privacidade | Mesma solução da RN10 |

---

## 3. Roteiro de demonstração

Antes de começar, importe o `banco.sql` de novo para partir dos dados originais.

1. **Página inicial** (`localhost:8000`): mostrar a frase de destaque e os 4 cards com as funcionalidades.
2. **Criar conta**: clicar em "Criar conta".
   - Enviar com campos vazios e senhas diferentes: as mensagens do JavaScript aparecem sem recarregar.
   - Tentar `teste@subcontrol.com`: o PHP responde que o e-mail já existe.
   - Criar uma conta nova: aparece a mensagem verde no login.
3. **Login**:
   - Errar a senha: aparece "E-mail ou senha incorretos.".
   - Entrar com `teste@subcontrol.com` / `123456`.
   - Mostrar o botão de olho.
4. **Cadastrar assinatura (ponto principal)**: em "+ Nova assinatura", mostrar os **campos calculados em JavaScript**.
   - Digitar R$ 120 e trocar a periodicidade entre mensal, trimestral e anual: o custo mensal e o anual mudam na hora.
   - Escolher uma data: aparece "Renova em X dias".
   - Clicar em Salvar com o valor 0: aparece a mensagem de erro.
   - Corrigir e salvar.
5. **Listar e filtrar**: buscar "net", filtrar por Categoria = Streaming e Status = Ativa e clicar em "Limpar".
6. **Editar e mudar status**: editar a Netflix (o resumo já vem calculado) e mudar o status para "Suspensa". A etiqueta fica amarela.
7. **Excluir**: clicar em Excluir, cancelar a confirmação, depois confirmar. O item some.
8. **Dashboard**: o gasto mensal e a projeção mudaram por causa da Netflix suspensa. Mostrar a próxima renovação e as barras por categoria.
9. **Alertas**: clicar no sino e mostrar as assinaturas que vencem em até 7 dias ("vence hoje" e "vence em X dias").
10. **Perfil**:
    - Trocar o nome: muda na barra superior.
    - Desligar "Alertas de renovação": o sino zera e a página de alertas mostra o aviso.
    - Religar.
11. **Sair**: clicar em Sair e tentar abrir `localhost:8000/dashboard.php`. A página volta para o login.

Extra, se der tempo: reduzir a janela (ou usar F12 → modo celular) para mostrar o layout responsivo.

---

## 4. Divisão da explicação do código

| Integrante | Parte | Arquivos | Pontos para explicar |
|---|---|---|---|
| **Davi** | Banco, conexão e login | `banco.sql`, `conexao.php`, `cadastro.php`, `login.php`, `logout.php`, `verifica_login.php` | As 3 tabelas e as chaves estrangeiras; PDO e prepared statements; `password_hash` / `password_verify`; `$_SESSION` e `session_regenerate_id`; como o `verifica_login.php` protege as páginas |
| **João Pedro** | JavaScript (cálculos e validações) | `js/script.js` | `calcularCustos()` passo a passo; `custoMensal()` e `formatarReais()`; cálculo de dias com `Date`; `validarCadastro()` e `validarAssinatura()`; por que validar também no PHP |
| **Luís Eduardo** | CRUD de assinaturas em PHP | `nova_assinatura.php`, `assinaturas.php`, `editar_assinatura.php`, `excluir_assinatura.php` | `INSERT`, `SELECT`, `UPDATE` e `DELETE`; consulta montada com os filtros; `usuario_id` em toda consulta (RN10); exclusão por POST com `confirm()` |
| **Natan** | Dashboard, alertas e CSS | `dashboard.php`, `alertas.php`, `funcoes.php`, `partes/`, `css/style.css` | Soma dos gastos com `custoMensal()`; barra de categoria com `width` em %; critério dos alertas (RN08); variáveis CSS, Grid/Flexbox e media queries |

---

## 5. Explicação simples dos trechos mais importantes

### PDO com prepared statements

```php
$consulta = $pdo->prepare('SELECT id, nome, email, senha FROM usuarios WHERE email = ?');
$consulta->execute([$email]);
$usuario = $consulta->fetch();
```

O `?` é um espaço reservado. O PHP envia o comando e o valor **separados** para o MySQL, então o que o usuário digita nunca vira parte do comando SQL. Isso impede o **SQL Injection**: alguém digitar `' OR 1=1 --` no e-mail para entrar sem senha. Usamos esse formato em todas as consultas que recebem dados do usuário.

### password_hash e password_verify

```php
$hash = password_hash($senha_digitada, PASSWORD_DEFAULT);   // no cadastro
password_verify($senha_digitada, $usuario['senha']);         // no login
```

A senha **nunca** é salva como foi digitada. O `password_hash` gera um código embaralhado (hash) que não dá para "desembaralhar". No login, o `password_verify` aplica a mesma conta na senha digitada e compara com o hash salvo. Se alguém roubar o banco, não vê as senhas.

### Sessão ($_SESSION)

```php
// login.php: depois de conferir a senha
session_regenerate_id(true);
$_SESSION['usuario_id'] = $usuario['id'];

// verifica_login.php: no topo de toda página interna
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
```

A sessão é uma "memória" que o servidor guarda para cada visitante. Ao logar, guardamos o id do usuário nela. Toda página interna confere se esse id existe; se não existe, a pessoa não está logada e volta para o login. O mesmo `$_SESSION['usuario_id']` é usado em todas as consultas para mostrar só as assinaturas daquela pessoa. O `session_regenerate_id` troca o código da sessão no login, por segurança.

### calcularCustos() (campos calculados em JavaScript)

```js
function calcularCustos() {
    const valor = parseFloat(document.getElementById('valor').value);          // 1. lê
    const periodicidade = document.getElementById('periodicidade').value;
    const data = document.getElementById('data_renovacao').value;

    let mensal = 0;
    if (valor > 0 && periodicidade !== '') {
        mensal = custoMensal(valor, periodicidade);                             // 2. converte
    }
    const anual = mensal * 12;                                                  // 3. ×12

    document.getElementById('custo_mensal').value = formatarReais(mensal);      // 4. mostra
    document.getElementById('custo_anual').value = formatarReais(anual);
    document.getElementById('dias_renovacao').value = textoDias(data);          // 5. dias
}
```

A função roda **a cada tecla ou troca de opção**, porque está ligada aos eventos `input` e `change` do formulário. Ela:
1. Lê o valor, a periodicidade e a data.
2. Converte para custo mensal: trimestral ÷ 3, semestral ÷ 6, anual ÷ 12.
3. Multiplica por 12 para ter o custo anual.
4. Mostra tudo em reais com `toLocaleString('pt-BR', {style: 'currency', currency: 'BRL'})`.
5. Calcula os dias até a renovação. Subtrair duas datas em JavaScript dá a diferença em milissegundos, e dividir por 86.400.000 dá a diferença em dias.

Os campos do resumo são `readonly` e não têm `name`: servem só para o usuário ver. O PHP não usa esses valores, ele calcula de novo com a função `custoMensal()` do `funcoes.php`, que segue exatamente a mesma regra.
