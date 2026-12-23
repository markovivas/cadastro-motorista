# Cadastro de Motorista

Plugin WordPress para cadastro e gestão de motoristas.

## Funcionalidades

- Formulário de cadastro com seções:
  - Identificação (data automática, matrícula, nome)
  - Dados funcionais e de contato (vínculo, secretaria, cargo, telefone)
  - Informações da CNH (número, categoria, vencimento, cópia digitalizada)
  - Documentação complementar (anexos opcionais)
- Painel administrativo para listar, visualizar, editar, excluir e exportar cadastros (CSV)
- Upload de documentos (PDF, JPG, PNG, até 5MB)
- Destaque de CNH vencida na listagem
- Shortcode para formulário público (usuários logados)

## Shortcode

```text
[cadastro_motorista]
```

Exibe o formulário de cadastro. Quando o usuário está logado, os campos **Matrícula** (usuário) e **Nome completo** (nome do perfil) são preenchidos automaticamente, podendo ser alterados. A **Data do cadastro** é preenchida pelo sistema e não é editável.

## Instalação

1. Copie a pasta `cadastro_motorista` para `wp-content/plugins/`.
2. Ative o plugin em **Plugins** no painel do WordPress.
3. Acesse o menu **Motoristas** para gerenciar os cadastros.

## Permissões

- Gerenciamento (admin): capacidade `manage_options`.
- Envio pelo formulário (shortcode): usuário autenticado.

## Observações

- Os arquivos enviados são armazenados na biblioteca de mídia do WordPress.
- A tabela criada na ativação é `{$prefix}cadastro_motoristas`.
- As listas de vínculos e secretarias podem ser ajustadas via filtros:
  - `cadastro_motorista_vinculos`
  - `cadastro_motorista_secretarias`
