# SubControl

Sistema web para organizar assinaturas (Netflix, Spotify etc.): você cadastra seus serviços e o sistema calcula os gastos mensais e anuais e mostra alertas das renovações dos próximos 7 dias.

> O SubControl **não** faz pagamentos, **não** cancela serviços e **não** envia e-mail nem SMS. Tudo fica só dentro do sistema.

Projeto acadêmico da disciplina Desenvolvimento Web (CEUB), feito com HTML, CSS, JavaScript, PHP e MySQL. Não precisa de XAMPP: o sistema roda com o servidor que já vem no PHP.

---

## 1. O que você precisa instalar

| Programa | Versão | Para quê |
|---|---|---|
| **PHP** | 8 ou mais nova | Roda o sistema |
| **MySQL** (ou MariaDB) | 8 ou mais nova | Guarda os dados |

O passo a passo abaixo é para **Windows**. Para macOS e Linux, veja a seção 7.

### 1.1 Instalar o PHP

1. Acesse **https://windows.php.net/download** e baixe o **Zip** da versão **PHP 8.4, "VS17 x64 Thread Safe"**.
2. Extraia o conteúdo para a pasta **`C:\php`**. O arquivo `php.exe` precisa ficar em `C:\php\php.exe`.
3. Abra o **PowerShell** e rode um comando de cada vez:

   Coloca o PHP no PATH, para o comando `php` funcionar em qualquer pasta:
   ```powershell
   [Environment]::SetEnvironmentVariable('Path', [Environment]::GetEnvironmentVariable('Path', 'User') + ';C:\php', 'User')
   ```
   Cria o arquivo de configuração do PHP:
   ```powershell
   Copy-Item C:\php\php.ini-development C:\php\php.ini
   ```
   Ativa a extensão que liga o PHP ao MySQL (`pdo_mysql`):
   ```powershell
   (Get-Content C:\php\php.ini) -replace '^;\s*extension_dir = "ext"', 'extension_dir = "C:\php\ext"' -replace '^;extension=pdo_mysql', 'extension=pdo_mysql' | Set-Content C:\php\php.ini
   ```
4. **Feche o PowerShell e abra de novo** e confira a instalação:
   ```powershell
   php -v
   ```
   ```powershell
   php -m
   ```
   O primeiro comando deve mostrar `PHP 8.4...`. Na lista do segundo deve aparecer **`pdo_mysql`**.

### 1.2 Instalar o MySQL

1. Acesse **https://dev.mysql.com/downloads/mysql/** e baixe o **MySQL Community Server 8.4 LTS**, opção **Windows (x86, 64-bit), MSI Installer**. No pedido de login, clique em "No thanks, just start my download".
2. Rode o instalador com as opções padrão. No final ele abre o **MySQL Configurator**:
   - Mantenha a porta **3306**.
   - Defina a **senha do usuário root** e **anote**: ela vai no `conexao.php` (passo 3).
   - Deixe marcado para rodar como **serviço do Windows** ("Windows Service"). Assim o MySQL liga sozinho junto com o computador.
3. Coloque o comando `mysql` no PATH:
   ```powershell
   [Environment]::SetEnvironmentVariable('Path', [Environment]::GetEnvironmentVariable('Path', 'User') + ';C:\Program Files\MySQL\MySQL Server 8.4\bin', 'User')
   ```
   Depois **feche e abra o PowerShell de novo**.

> **Quer usar MariaDB?** Também funciona. Mas no Windows 11, o **Controle Inteligente de Aplicativos** pode bloquear o MariaDB durante a instalação, com a mensagem "foi bloqueado pela política do Device Guard". Se isso acontecer, use o MySQL.

---

## 2. Criar o banco de dados

O arquivo **`banco.sql`** cria o banco `subcontrol`, as tabelas, as categorias e um usuário de teste com assinaturas de exemplo.

No PowerShell, entre na pasta do projeto. Troque o caminho pelo da pasta no seu computador:
```powershell
cd "C:\caminho\para\subcontrol"
```

Importe o banco. O MySQL vai pedir a senha do root que você definiu:
```powershell
cmd /c "mysql -u root -p --default-character-set=utf8mb4 < banco.sql"
```

**Pelo programa gráfico:** se preferir, abra o `banco.sql` no **MySQL Workbench** (ou DBeaver/HeidiSQL), conecte com o usuário `root` e execute o script inteiro (no Workbench, é o botão ⚡).

> Rodar o `banco.sql` de novo **apaga tudo** e recria os dados de exemplo. É útil para "zerar" o sistema antes de uma apresentação.

---

## 3. Configurar a conexão

Abra o arquivo **`conexao.php`**. No topo estão as 4 variáveis da conexão:

```php
$host    = 'localhost';
$banco   = 'subcontrol';
$usuario = 'root';
$senha   = '';
```

Coloque em `$senha` a senha do root que você definiu no MySQL, entre as aspas. Por exemplo: `$senha = 'minhasenha';`. Se o root não tiver senha, deixe `''`.

---

## 4. Rodar o sistema

1. No PowerShell, dentro da pasta do projeto, inicie o servidor do PHP:
   ```powershell
   php -S localhost:8000
   ```
2. Abra o navegador em **http://localhost:8000**.
3. **Deixe o PowerShell aberto** enquanto usa o sistema. Para desligar o servidor, aperte `Ctrl + C` nele.

### Login de teste (já vem no banco)

| E-mail | Senha |
|---|---|
| `teste@subcontrol.com` | `123456` |

Esse usuário já tem 8 assinaturas de exemplo. O dashboard deve mostrar **6 ativas, gasto mensal de R$ 150,01 e projeção anual de R$ 1.800,07**, e o sino deve mostrar **3 alertas**.

---

## 5. Como criar uma conta

1. Na página inicial (http://localhost:8000), clique em **"Criar conta"**.
2. Preencha os campos:

   | Campo | Regra | Exemplo |
   |---|---|---|
   | **Nome completo** | Obrigatório | `Maria Silva` |
   | **E-mail** | Precisa ter formato válido e **não pode estar cadastrado** | `maria.silva@example.com` |
   | **Senha** | Pelo menos **6 caracteres** | `maria123` |
   | **Confirmar senha** | Igual à senha | `maria123` |

   O ícone de olho (👁) mostra ou esconde a senha digitada.
3. Clique em **"Criar minha conta"**.
4. Você vai para a tela de login com a mensagem **"Conta criada com sucesso!"**. Entre com o e-mail e a senha que acabou de criar.

**Sobre o e-mail:**
- **Não precisa ser um e-mail de verdade.** O sistema nunca envia mensagens, só confere o formato. Endereços terminados em `@example.com` são reservados para testes e não pertencem a ninguém.
- **Não dá para repetir:** `teste@subcontrol.com` já existe no banco. Tentar usá-lo mostra "Este e-mail já está cadastrado.".

**Se algo estiver errado,** as mensagens aparecem em vermelho acima do formulário, sem recarregar a página.

**A conta nova começa vazia.** Use **"+ Nova assinatura"** para cadastrar seus serviços. Cada conta só vê as próprias assinaturas.

---

## 6. Problemas comuns

| Mensagem ou sintoma | Causa | Como resolver |
|---|---|---|
| `php não é reconhecido como comando` | O PowerShell foi aberto antes de mudar o PATH | Feche e abra o PowerShell de novo |
| `could not find driver` | A extensão `pdo_mysql` não está ativa | Refaça o 3º comando do passo 1.1 e confira com `php -m` |
| `Access denied for user 'root'` | A senha no `conexao.php` está errada | Ajuste `$senha` (passo 3) |
| `No connection could be made` ou `Connection refused` | O MySQL está desligado | Abra `services.msc` e inicie o serviço **MySQL** |
| `Unknown database 'subcontrol'` | O `banco.sql` não foi importado | Refaça o passo 2 |
| Acentos aparecem errados (`MÃºsica`) | O banco foi importado sem UTF-8 | Importe de novo com `--default-character-set=utf8mb4` (passo 2) |
| `O token '<' é reservado` | O PowerShell não aceita `<` direto | Use o comando com `cmd /c "..."` do passo 2 |
| A porta 8000 já está em uso | Outro programa usa essa porta | Rode `php -S localhost:8080` e acesse http://localhost:8080 |

---

## 7. macOS e Linux

Os passos 2 a 5 são iguais. Só a instalação muda:

- **macOS** (com Homebrew):
  ```bash
  brew install php mysql
  brew services start mysql
  ```
- **Ubuntu/Debian:**
  ```bash
  sudo apt install php php-mysql mysql-server
  ```

No terminal do macOS e do Linux o `<` funciona direto: `mysql -u root -p < banco.sql`.

---

## Estrutura do projeto

```
subcontrol/
├── banco.sql                -> cria o banco, as tabelas e os dados de teste
├── conexao.php              -> conexão com o MySQL (ajuste a senha aqui)
├── verifica_login.php       -> bloqueia as páginas internas para quem não está logado
├── funcoes.php              -> formatar dinheiro e data, custo mensal, dias até a data
├── index.php                -> página inicial
├── cadastro.php             -> criar conta
├── login.php / logout.php   -> entrar e sair
├── dashboard.php            -> painel com os gastos
├── assinaturas.php          -> lista, busca e filtros
├── nova_assinatura.php      -> cadastrar assinatura (campos calculados em JavaScript)
├── editar_assinatura.php    -> editar e mudar o status
├── excluir_assinatura.php   -> excluir
├── alertas.php              -> renovações dos próximos 7 dias
├── perfil.php               -> dados da conta e troca de senha
├── partes/                  -> topo, menu e rodapé usados em todas as páginas
├── css/style.css            -> todo o visual
├── js/script.js             -> cálculos e validações
└── img/                     -> coloque aqui o logo.png (opcional)
```

O guia para a apresentação do trabalho (requisitos, roteiro e divisão entre os integrantes) está em **[APRESENTACAO.md](APRESENTACAO.md)**.
