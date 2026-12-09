<?php

namespace Database\Seeders;

use App\Models\AiIntent;
use App\Models\AiKnowledge;
use Illuminate\Database\Seeder;

/**
 * Knowledge base derived from the previous storage/app/ai/website-knowledge.txt.
 * Answers use {placeholders} so they always reflect the live CMS content.
 */
class AskPedsSeeder extends Seeder
{
    public function run(): void
    {
        if (AiIntent::exists()) {
            return;
        }

        $intents = [
            'greeting' => ['Greeting', ['hi', 'hello', 'hey', 'good morning', 'good afternoon', 'good evening', 'yo', 'greetings'],
                "Hello! 👋 I'm AskPeds AI. I can tell you about Pedro's skills, projects, experience, services, or how to contact him. What would you like to know?", null, null],
            'thanks' => ['Thanks', ['thanks', 'thank you', 'thx', 'appreciate', 'great', 'awesome', 'cool'],
                "You're welcome! Is there anything else you'd like to know about Pedro's work?", null, null],
            'goodbye' => ['Goodbye', ['bye', 'goodbye', 'see you', 'later', 'take care'],
                'Thanks for visiting! Feel free to reach out through the Contact section anytime. 👋', 'Contact', '/#contact'],
            'about' => ['About Pedro', ['who', 'about', 'background', 'introduce', 'yourself', 'profile', 'who is', 'bio', 'what does', 'what do you do', 'do for a living', 'tell me about'],
                "{owner_name} is a software developer focused on practical technology that solves real business problems — web, desktop, mobile and API-driven platforms. More in the About section.", 'About', '/#about'],
            'skills' => ['Skills & Technologies', ['skill', 'technology', 'tech', 'stack', 'language', 'framework', 'tool', 'know', 'angular', 'laravel', 'csharp', 'dotnet', 'ionic', 'react', 'sql', 'mysql', 'firebase', 'php', 'typescript'],
                "Pedro's skills include: {skills_list}. See the Skills section for details.", 'Skills', '/#skills'],
            'projects' => ['Projects', ['project', 'portfolio', 'work', 'built', 'build', 'app', 'application', 'system', 'nexsuz', 'payroll', 'todo', 'sample', 'case study'],
                "Here are Pedro's published projects:{projects_list}", 'Projects', '/#projects'],
            'experience' => ['Experience', ['experience', 'job', 'career', 'work history', 'company', 'employ', 'mariosoft', 'position', 'role', 'years'],
                "Pedro's experience:{experience_list}", 'Experience', '/#experience'],
            'services' => ['Services', ['service', 'offer', 'hire', 'help', 'provide', 'freelance', 'develop for', 'can you build'],
                "Pedro offers these services:{services_list}", 'Services', '/#services'],
            'contact' => ['Contact', ['contact', 'email', 'phone', 'reach', 'call', 'message', 'touch', 'number', 'hire', 'location', 'where'],
                "You can reach Pedro at {contact_email} or {contact_phone}, or send a message through the Contact section.", 'Contact', '/#contact'],
            'clients' => ['Clients', ['client', 'customer', 'company worked', 'partner', 'testimonial'],
                "Published clients:{clients_list}", 'Projects', '/#projects'],
            'askpeds' => ['About AskPeds AI', ['askpeds', 'bot', 'chatbot', 'ai', 'assistant', 'are you', 'chatgpt', 'gemini'],
                "I'm AskPeds AI — a custom rule-based assistant built for this portfolio. I match your question against a knowledge base the site owner maintains. I'm not a generative AI model.", null, null],
        ];

        $ids = [];
        foreach ($intents as $name => [$label, $keywords, $response, $linkLabel, $linkRoute]) {
            $ids[$name] = AiIntent::create([
                'name' => $name, 'label' => $label, 'keywords' => $keywords, 'default_response' => $response,
                'link_label' => $linkLabel, 'link_route' => $linkRoute, 'is_active' => true,
            ])->id;
        }

        $knowledge = [
            ['about', 'Who is Pedro?', "{owner_name} is a software developer focused on creating practical technology that solves real business problems. His work spans web applications, desktop systems, mobile applications and API-driven platforms.", ['who is', 'about', 'introduce'], true, true, 10],
            ['skills', 'What are Pedro\'s skills?', "Pedro's skills include: {skills_list}. Check the Skills section for proficiency levels.", ['skills', 'good at', 'expertise'], true, true, 10],
            ['skills', 'What technologies does Pedro use?', "Frontend: Angular, HTML, CSS, JavaScript, TypeScript. Backend: Laravel, PHP, C#, .NET. Mobile: Ionic, Angular, Capacitor. Database: MySQL, SQL Server, Firebase.", ['technologies', 'tech stack', 'frontend', 'backend', 'database', 'mobile'], true, false, 8],
            ['skills', 'Does Pedro know Angular?', 'Yes — Angular is one of Pedro\'s main frontend technologies. This portfolio itself is built with Angular.', ['angular', 'frontend'], false, false, 5],
            ['skills', 'Does Pedro know Laravel?', 'Yes — Pedro builds backends and REST APIs with Laravel and PHP.', ['laravel', 'php'], false, false, 5],
            ['skills', 'Does Pedro know C# and .NET?', 'Yes — C# / .NET with SQL Server is a core part of Pedro\'s work, including business systems such as payroll.', ['csharp', 'dotnet', 'c sharp', 'sql server'], false, false, 5],
            ['skills', 'Does Pedro build mobile apps?', 'Yes — Pedro builds cross-platform mobile apps with Ionic, Angular and Capacitor, and has also worked with React Native and Expo.', ['mobile', 'ionic', 'android', 'ios', 'react native'], false, false, 5],
            ['projects', 'What projects has Pedro worked on?', "Here are Pedro's published projects:{projects_list}", ['projects', 'worked on', 'portfolio'], true, true, 10],
            ['projects', 'What is Nexsuz?', 'Nexsuz is a professional networking platform connecting job seekers, professionals, recruiters and companies, built with Angular, Laravel, MySQL and Cloudflare. A mobile version is coming soon.', ['nexsuz', 'networking'], false, false, 6],
            ['projects', 'Tell me about the payroll system.', 'The Customize Payroll System is a Mariosoft business payroll system for employee records, salary computation, deductions and payslip generation, built with C#, .NET and SQL Server.', ['payroll', 'payslip', 'salary'], false, false, 6],
            ['experience', 'Tell me about Pedro\'s experience.', "Pedro's experience:{experience_list}\nSee the Experience section for details.", ['experience', 'work history', 'career'], true, true, 10],
            ['experience', 'Where does Pedro work?', 'Pedro currently works as a Full Stack Developer at MarioSoft Solutions Inc., developing business applications, payroll systems, REST APIs and modern web interfaces.', ['work', 'employer', 'company', 'mariosoft', 'currently'], false, false, 6],
            ['services', 'What services does Pedro offer?', "Pedro offers:{services_list}", ['services', 'offer', 'hire'], true, true, 9],
            ['contact', 'How can I contact Pedro?', "Email: {contact_email}\nPhone: {contact_phone}\nLocation: {location}\nYou can also send a message through the Contact section.", ['contact', 'email', 'phone', 'reach'], true, true, 10],
            ['contact', 'Is Pedro available for projects?', 'Yes — Pedro is open to new projects and opportunities. Send the details through the Contact section.', ['available', 'availability', 'freelance', 'hire', 'open'], true, false, 7],
            ['contact', 'Where is Pedro located?', 'Pedro is based in {location}.', ['location', 'based', 'where', 'live', 'country'], false, false, 5],
            ['contact', 'Can I download Pedro\'s resume?', 'Yes — use the "Download Resume" button in the Home section.', ['resume', 'cv', 'download'], true, false, 6],
            ['askpeds', 'Are you a real AI?', "I'm AskPeds AI, a custom rule-based assistant. I answer from a knowledge base maintained by the site owner using keyword matching, intent recognition and similarity scoring — I'm not a generative AI model.", ['real ai', 'chatgpt', 'gpt', 'human', 'bot'], true, false, 4],
        ];

        foreach ($knowledge as [$intent, $q, $a, $kw, $faq, $suggested, $priority]) {
            AiKnowledge::create([
                'intent_id' => $ids[$intent], 'question' => $q, 'answer' => $a, 'keywords' => $kw,
                'is_faq' => $faq, 'is_suggested' => $suggested, 'priority' => $priority, 'is_active' => true,
                'link_label' => $intents[$intent][3], 'link_route' => $intents[$intent][4],
            ]);
        }
    }
}
