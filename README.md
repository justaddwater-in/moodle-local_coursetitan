# CourseTitan: AI Course Generator for Moodle

**AI course generator for Moodle. Bring your own OpenAI, Claude or Gemini key, no middleman.**

[![License: GPL v3](https://img.shields.io/badge/License-GPLv3-blue.svg)](https://www.gnu.org/licenses/gpl-3.0)
[![Moodle 4.2+](https://img.shields.io/badge/Moodle-4.2%2B-f98012.svg)](https://moodle.org)
[![PHP 8.0+](https://img.shields.io/badge/PHP-8.0%2B-777bb4.svg)](https://www.php.net)
[![AI: OpenAI | Claude | Gemini](https://img.shields.io/badge/AI-OpenAI%20%7C%20Claude%20%7C%20Gemini-black.svg)](#supported-ai-providers)

CourseTitan is a free, open-source **Moodle plugin that creates complete courses with AI**.
Paste lecture notes or upload a syllabus, Word document, PowerPoint deck or PDF, and CourseTitan
builds a ready-to-review Moodle course in a single SCORM activity.

It connects **directly to OpenAI (GPT models), Anthropic Claude or Google Gemini** with your own API key.
There is no third-party service in between, no subscription and no per-course fee. You pay only
for the AI tokens you use, and your teaching material goes straight from your Moodle server to
the AI provider you choose.

![CourseTitan generating a Moodle course with AI](docs/screenshot-generator.png)

## Contents

- [Why CourseTitan](#why-coursetitan)
- [Features](#features)
- [How AI course generation works](#how-ai-course-generation-works)
- [Supported AI providers](#supported-ai-providers)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Who can generate courses](#who-can-generate-courses)
- [Privacy and data handling](#privacy-and-data-handling)
- [Troubleshooting](#troubleshooting)
- [FAQ](#faq)
- [Roadmap](#roadmap)
- [Contributing](#contributing)
- [License](#license)

## Why CourseTitan

Building a Moodle course by hand takes days: structuring topics, writing lessons, drafting quiz
questions and setting up forums. Many AI course creation tools speed this up but route your
content through their own servers and charge per course or per seat.

CourseTitan takes a different approach:

- **No vendor lock-in.** Your API key, your provider, your Moodle server.
- **No middleman.** Requests go directly to OpenAI, Anthropic or Google.
- **Real Moodle activities.** Courses are built with Moodle's own APIs, not imported as a
  backup file, so everything is editable like any course you made yourself.
- **Safe by default.** New courses are hidden from students until a teacher reviews them.

## Features

- **One-click course generation** from text or uploaded files
- **Lesson pages** with headings, lists, tables and worked examples
- **Moodle quizzes** with multiple-choice questions (one correct answer, feedback on every
  option) and true/false questions, added to the question bank and ready to attempt. Quizzes
  use the generated lessons in their section and retain the configured number of distinct questions.
- **Discussion forums** with a clear task for learners
- **SCORM review before course creation.** Edit teaching text and knowledge checks
  on the canvas, organise slides, and check the learner experience in **Learner preview**
  before choosing **Create course**. Full-course SCORM drafts can support a printable
  completion certificate.
- **Activity completion** follows the site's course defaults. When enabled, learners complete
  pages by viewing them, forums by posting, and quizzes by passing or receiving a grade when
  no passing score is set.
- **Multiple source formats:** `.txt`, `.md`, `.csv`, `.html`, `.docx` (Word), `.pptx`
  (PowerPoint) and text-based `.pdf`
- **Writes in your source's language** by default, or follows standing instructions you set
  (language, tone, audience, curriculum standards)
- **Live progress** while the outline, activities and course are built
- **Reliable structured output:** every AI response must match a JSON Schema, enforced by the
  provider, then checked for quality before anything is created
- **Automatic repair:** invalid activity output gets a retry. Standard generation reports any
  activities it skips. In-depth generation requires every planned activity to pass validation.
- **Prompt caching** keeps costs down when a course has many activities
- **HTML sanitising** of all AI-written content with Moodle's built-in purifier
- **Connection tester** for checking API keys and models from the admin panel
- **Moodle Privacy API declarations** for the AI providers that receive source material

## Visual SCORM studio

Generate a course to open Course Studio. Select a slide and click its
heading or text to edit it. Knowledge-check answer options and feedback are editable on
the canvas. Hover over a slide thumbnail to reveal its actions. Use **Undo** to restore
a removed slide. Each SCORM activity needs at least one visible slide.

**Ask AI** edits the active slide. Click an editable text element to target that element,
or click the canvas background to return to whole-slide editing. Review the result on
the canvas and select **Keep change** or **Undo**. With OpenAI or Gemini, you can ask
for an illustration. Accepted images are saved in the draft and included in the SCORM ZIP.
Use **Add with AI** to insert new
teaching slides before or after an existing slide.

Studio saves edits in Moodle after a short pause. Use **Save draft** to save immediately, and reload the same tab to reopen it.
Use **Learner preview** before selecting **Create course** or **Download SCORM**.

Drafts can store optional `hide_intro`, `hide_source` and `hide_completion` flags for
removed overview, introduction, reference, and completion screens. Existing drafts
default to showing those screens. Teaching and assessment slides are removed from their
respective lists. These draft edits require no database migration.

## How AI course generation works

Choose the Moodle category and AI provider. Enter instructions
and any pasted notes together in **Course brief and source notes**. Start a separate
`Source:` heading in the same field to distinguish reference notes from instructions.
You can upload resources alone or alongside the brief. The default generates a compact SCORM course.
Under **Advanced options**, choose **Standard** to generate native Moodle pages, quizzes and forums,
or enable in-depth generation. For a fixed-length SCORM course, include a count such as “10 slides” in the brief.

1. **Design the outline.** CourseTitan plans the units and maps each supplied source excerpt to the relevant unit.
2. **Write the lessons.** Your brief and resources guide the learning approach. **Generate an in-depth course**
   adds detailed explanations and may spend extra AI requests expanding short screens.
3. **Review and package.** Course Studio opens the editable draft. **Create course** adds one SCORM
   activity to Moodle. **Export** downloads the SCORM ZIP. The editor saves drafts automatically.
   Open **My generated courses** to resume a draft or edit a published course. Single SCORM projects
   reopen in Studio, and native Moodle courses open in Moodle editing mode.

Every response is constrained by a fixed JSON Schema (see `classes/schema.php`), enforced natively
by the AI provider: OpenAI Structured Outputs, Claude structured outputs and Gemini structured output. A
validator
(`classes/validator.php`) then checks the rules a schema cannot express, such as exactly one
correct answer per question, a minimum number of questions and real page content.

## Supported AI providers

| Provider | Default model | Notes |
|----------|---------------|-------|
| **OpenAI** | `gpt-5-mini` | Any model that supports Structured Outputs (`json_schema`) |
| **Anthropic Claude** | `claude-sonnet-5-5` | Any Claude model that supports structured outputs |
| **Google Gemini** | `gemini-3.8-flash` | Gemini models that support structured output |

You can store keys for all providers and switch between them in one setting. Model names are
free text, so you can move to newer models without updating the plugin.

## Requirements

- **Moodle 4.2 or later** (tested on Moodle 4.5)
- **PHP 8.0 or later** with the `curl`, `zip`, `mbstring` and `dom` extensions
- An **OpenAI**, **Anthropic** or **Google Gemini API key**
- Outbound HTTPS from your Moodle server to `api.openai.com`, `api.anthropic.com` and/or `generativelanguage.googleapis.com`

## Installation

**From a ZIP file**

1. Download the latest release ZIP.
2. In Moodle, go to **Site administration → Plugins → Install plugins** and upload the ZIP.
3. Follow the on-screen upgrade steps.

**With Git**

```bash
cd /path/to/moodle/local
git clone <this-repository-url> coursetitan
```

Then visit **Site administration → Notifications** to complete the installation.

The PDF parser library is bundled in `vendor/`, so you do not need to run Composer.

## Configuration

Go to **Site administration → Plugins → Local plugins → CourseTitan → Settings**.

| Setting | Default | Description |
|---------|---------|-------------|
| Active provider | OpenAI | Which AI provider generates courses |
| OpenAI API key / model | `gpt-5-mini` | Used when OpenAI is active |
| Anthropic API key / Claude model | `claude-sonnet-5-5` | Used when Claude is active |
| Google Gemini API key / model | `gemini-3.8-flash` | Used when Gemini is active |
| Course category | Category 1 | Default category for new courses |
| Make new courses visible | Off | Keep generated courses hidden until reviewed |
| Max sections | 6 | Upper limit on course sections |
| Max activities per section | 4 | Activities per section |
| Questions per quiz | 5 | Questions written for each quiz |
| Quiz passing score | 70% | Score required to pass a native Moodle quiz. Select no passing score for practice quizzes that only require a grade. |
| Standing instructions | empty | Added to every generation, e.g. language or audience |
| Max output tokens | 16000 | Per AI response |
| Request timeout | 300 s | Per AI response |

After saving, open **CourseTitan → Test providers** to send a small test request to each
configured provider.

![CourseTitan provider test page](docs/screenshot-diagnostics.png)

## Who can generate courses

CourseTitan adds the capability `local/coursetitan:generate`, granted by default to the
**Manager** and **Course creator** roles. Users also need `moodle/course:create` in the target
category.

- **Admins and managers:** Site administration → Courses → Generate course with AI
- **Category course creators:** the category's **More → Generate course with AI** menu

## Privacy and data handling

- In-depth generation temporarily keeps source text and AI responses in Moodle's private
  temporary directory. Review retains the original text and instructions for targeted AI rewrites until the draft is published or discarded. Moodle's temporary file cleanup
  removes files left behind by abandoned runs.
- Source text and extracted file content are sent **only** to the AI provider you select, using
  your own API key. Your provider's data policies apply.
- External data flows are declared through Moodle's **Privacy API**.

## Troubleshooting

| Problem | Solution |
|---------|----------|
| "Moodle blocked the request" | Check **Site administration → General → Security → HTTP security** (cURL blocked hosts, allowed port 443), allow the selected provider hostname and check server DNS |
| HTTP 401 | The API key is wrong or revoked |
| HTTP 400 mentioning schema or response format | The model does not support structured outputs; choose a newer model |
| "Output was cut off at the token limit" | Increase **Max output tokens** |
| Progress only appears at the end | Your web server is buffering responses. On Apache, disable compression for `/local/coursetitan/stream.php`; nginx is handled automatically |
| A PDF produces no text | It is a scanned image. Export a text-based PDF instead |

## FAQ

**Is CourseTitan free?**
Yes. The plugin is free and open source under the GPL v3. You only pay your AI provider for usage.

**Does it work with ChatGPT?**
It uses the OpenAI API, which serves the same GPT models behind ChatGPT. You need an API key
from the OpenAI platform; a ChatGPT subscription is not an API key.

**Can I use Claude or Gemini instead of OpenAI?**
Yes. Add the corresponding Anthropic or Google Gemini API key and select that provider.

**Will students see AI-generated content straight away?**
No. Generated courses are hidden by default. Teachers should review and edit every activity
before making the course visible.

**What languages are supported?**
CourseTitan writes in the language of your source material, unless your standing instructions
say otherwise. Quality depends on the AI model you choose.

**What format does the generator produce?**
The generator creates one SCORM 1.2 activity per course. The package includes unit navigation,
worked examples, guided practice, knowledge checks, and resume tracking.

**Is my content used to train AI models?**
That depends on your AI provider's API terms. CourseTitan sends source material to the
selected provider and uses Moodle's private temporary directory for generation checkpoints
and SCORM drafts. Moodle removes abandoned drafts during temporary file cleanup.

**Which Moodle versions are supported?**
Moodle 4.2 and later. It has been tested on Moodle 4.5.

## Roadmap

- More activity types: Lesson, Feedback and Choice
- Optional AI-generated images
- Additional providers (Azure OpenAI, local models via an OpenAI-compatible API)
- Regenerate a single activity from the course page

Ideas and feature requests are welcome in the issue tracker.

## Contributing

Bug reports, translations and pull requests are welcome. Please follow the
[Moodle coding style](https://moodledev.io/general/development/policies/codingstyle) and include
PHPUnit tests where possible:

```bash
vendor/bin/phpunit --testsuite local_coursetitan_testsuite
```

## License

CourseTitan is licensed under the **GNU General Public License v3.0 or later**. See `LICENSE`.

Bundled third-party libraries are listed in `thirdpartylibs.xml`:
[smalot/pdfparser](https://github.com/smalot/pdfparser) (LGPL 3) and
[symfony/polyfill-mbstring](https://github.com/symfony/polyfill-mbstring) (MIT).

---

Built by **[JustAddWater](https://justaddwater.in)**, Moodle and eLearning specialists.
Need custom Moodle development, AI integrations or LMS consulting? [Get in touch](https://justaddwater.in).

**Keywords:** Moodle AI plugin, AI course generator, AI course creator for Moodle, Moodle course
builder, generate Moodle quizzes with AI, OpenAI Moodle plugin, Claude Moodle plugin, GPT course
generator, LMS AI, eLearning content generation, automatic course creation, instructional design AI.
