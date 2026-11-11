<?php

namespace Plugins\Faq\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Plugins\Faq\Models\FaqCategory;
use Plugins\Faq\Models\FaqItem;

class FaqDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Geral e Atendimento',
                'slug' => 'geral-e-atendimento',
                'description' => 'Perguntas básicas sobre nossos serviços, funcionamento e canais de contato.',
                'order' => 1,
                'status' => 'published',
                'faqs' => [
                    [
                        'question' => 'Quais são os canais e horários de suporte?',
                        'answer' => 'Nosso time de atendimento está disponível de segunda a sexta-feira, das 09h às 18h, via chat ao vivo, WhatsApp e e-mail. Para clientes dos planos premium, temos plantão 24/7 para chamados críticos.',
                        'order' => 1,
                    ],
                    [
                        'question' => 'Como posso redefinir minha senha de acesso?',
                        'answer' => 'Basta clicar no link "Esqueci minha senha" na tela de login. Enviaremos um link de recuperação com validade de 60 minutos diretamente para o seu e-mail cadastrado.',
                        'order' => 2,
                    ],
                ],
            ],
            [
                'name' => 'Planos e Faturamento',
                'slug' => 'planos-e-faturamento',
                'description' => 'Dúvidas sobre faturas, formas de pagamento, cancelamento e upgrades.',
                'order' => 2,
                'status' => 'published',
                'faqs' => [
                    [
                        'question' => 'Quais formas de pagamento são aceitas?',
                        'answer' => 'Aceitamos cartões de crédito (Visa, Mastercard, Elo, American Express), Pix com compensação instantânea e boleto bancário faturado para planos anuais.',
                        'order' => 1,
                    ],
                    [
                        'question' => 'Posso alterar meu plano a qualquer momento?',
                        'answer' => 'Sim! O upgrade é imediato e calculamos proporcionalmente os dias restantes do seu ciclo atual sem taxas adicionais.',
                        'order' => 2,
                    ],
                ],
            ],
            [
                'name' => 'Segurança e Privacidade',
                'slug' => 'seguranca-e-privacidade',
                'description' => 'Informações sobre criptografia, proteção de dados e conformidade com a LGPD.',
                'order' => 3,
                'status' => 'published',
                'faqs' => [
                    [
                        'question' => 'Como meus dados e arquivos são protegidos?',
                        'answer' => 'Utilizamos criptografia ponta a ponta (AES-256 e TLS 1.3), backups automáticos diários em regiões geograficamente isoladas e controle estrito de permissões baseado em funções (RBAC).',
                        'order' => 1,
                    ],
                ],
            ],
        ];

        foreach ($categories as $catData) {
            $faqs = $catData['faqs'] ?? [];
            unset($catData['faqs']);

            $catData['uuid'] = (string) Str::uuid();
            $category = FaqCategory::firstOrCreate(
                ['slug' => $catData['slug']],
                $catData
            );

            foreach ($faqs as $faqData) {
                $faqData['uuid'] = (string) Str::uuid();
                $faqData['category_id'] = $category->id;
                $faqData['status'] = 'published';

                FaqItem::firstOrCreate(
                    [
                        'category_id' => $category->id,
                        'question' => $faqData['question'],
                    ],
                    $faqData
                );
            }
        }
    }
}
