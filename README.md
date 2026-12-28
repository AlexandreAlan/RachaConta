# RachaConta

Divide a conta da casa, da viagem ou do churrasco, sem planilha. Cada um lança o que pagou e o app diz quem paga quem, juntando as dívidas em poucos pagamentos.

<p align="center"><img src="docs/grupo.png" width="300" alt="Tela do grupo no tema claro"> <img src="docs/escuro.png" width="300" alt="Tela do grupo no tema escuro"></p>

## O que faz

- Grupos com código de convite
- Despesa dividida por igual entre todos ou só entre quem participou
- Cálculo em centavos inteiros: a soma sempre fecha
- Registro de quem já pagou, com opção de desfazer
- Tema claro e escuro, feito pra tela de celular

## Rodar

Precisa de Docker com Compose.

```bash
cp .env.example .env    # preenche DB_PASS com uma senha forte
docker compose up -d --build
```

Abre http://localhost:8080. Pra atender outros aparelhos da rede, usa `BIND=0.0.0.0` no `.env`. Na internet, coloca atrás de um proxy com HTTPS.

## Testes

```bash
docker run --rm -v "$PWD":/x:ro php:8.4-cli php /x/tests/contas.php
python3 tests/fluxo.py http://127.0.0.1:8080    # cria contas de teste: não rodar em produção
```

## Ainda não tem

Recuperação de senha, divisão por valores diferentes e sair do grupo.
