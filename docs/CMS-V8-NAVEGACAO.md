# Navegação do CMS AWEGEE V8

A primeira etapa aplica a secção 4 do PRD V8 ao CMS Laravel existente. O menu tem 14 entradas de gestão e dois atalhos. A mesma configuração controla a ordem, os rótulos e a visibilidade por permissão.

| Área          | Destinos nesta etapa                                                                                             | Evolução dos módulos                                                                                                             |
| ------------- | ---------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| Visão geral   | Contagens de publicações, rascunhos e subscritores ativos quando autorizados.                                    | Actividade recente, calendário e métricas editoriais dependem dos fluxos e das fontes de dados correspondentes.                  |
| Editorial     | Listas separadas e edição existente de artigos, categorias e perfis de autor. Biblioteca de multimédia.          | Autores relacionais, revisão, agendamento e enriquecimento de media pertencem aos respectivos módulos.                           |
| Website       | Listas PT/EN para homepage e páginas. Header e footer abrem os campos correspondentes, incluindo o rodapé móvel. | O header e o footer usam a mesma revisão global por idioma. Publicar essa revisão aplica as alterações guardadas das duas áreas. |
| Newsletter    | Edições publicadas no site e gestão de subscritores existente.                                                   | Campanhas, envio e segmentos são etapas próprias.                                                                                |
| Administração | Criação e consulta de utilizadores, histórico editorial e configurações activas.                                 | Convites, edição de permissões e configurações de operação precisam dos fluxos de administração e auditoria.                     |

A ligação Minha conta concentra perfil, segurança e fim de sessão. O painel continua em /cms para preservar os endereços usados pela equipa. O website público e a API conservam os seus fluxos atuais.
