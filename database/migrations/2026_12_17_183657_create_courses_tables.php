<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Курсы
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description')->nullable(); // краткое содержание
            $table->string('thumbnail')->nullable(); // картинка в Яндекс.Облаке
            $table->string('status')->default('draft'); // draft | published
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });

        // Темы курса
        Schema::create('course_topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['course_id', 'position']);
        });

        // Уроки
        Schema::create('course_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_topic_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('position')->default(0);

            // Разделы урока (nullable — если раздела нет, он не отображается)
            $table->text('hook')->nullable();            // 1. Призыв / вопрос / ситуация
            $table->longText('content')->nullable();     // 3. Основной контент (HTML)
            $table->text('practice')->nullable();        // 5. Практика на неделю

            // 4. Видео (переиспользуем логику video_*)
            $table->string('video_platform')->nullable(); // rutube | vk
            $table->string('video_url')->nullable();

            // 6. Тест / эссе
            $table->boolean('has_test')->default(false);
            $table->boolean('has_essay')->default(false);

            $table->timestamps();

            $table->index(['course_topic_id', 'position']);
        });

        // Писания урока (связь с bible_verses)
        Schema::create('lesson_scriptures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_lesson_id')->constrained()->cascadeOnDelete();

            // Ссылка на конкретный стих (как в BibleVerseSelector)
            $table->unsignedSmallInteger('book_id');
            $table->string('book_name', 50);
            $table->unsignedSmallInteger('chapter_id');
            $table->unsignedSmallInteger('verse_id');
            $table->unsignedSmallInteger('verse_to_id')->nullable(); // диапазон
            $table->text('text')->nullable(); // сохранённый текст (на случай изменения Библии)

            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['course_lesson_id', 'position']);
        });

        // Преподаватели урока
        Schema::create('lesson_teacher', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_lesson_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['course_lesson_id', 'user_id']);
        });

        // Заявки/назначения на курс
        Schema::create('course_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // pending — заявка на рассмотрении
            // approved — назначен курс (доступ открыт)
            // rejected — отказано
            // completed — курс пройден
            $table->string('status')->default('pending');

            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->unique(['course_id', 'user_id']);
            $table->index('status');
        });

        // Прогресс по урокам
        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_enrollment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_lesson_id')->constrained()->cascadeOnDelete();

            // pending — не начат
            // in_progress — начат
            // essay_pending — эссе отправлено, ждёт проверки
            // completed — пройден
            $table->string('status')->default('pending');

            // Эссе
            $table->longText('essay_text')->nullable();
            $table->text('teacher_feedback')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('checked_at')->nullable();

            // Тест
            $table->json('test_answers')->nullable(); // ответы ученика
            $table->unsignedSmallInteger('test_score')->nullable(); // процент
            $table->boolean('test_passed')->nullable();

            $table->timestamps();

            $table->unique(['course_enrollment_id', 'course_lesson_id']);
        });

        // Тесты (привязан к уроку, максимум один на урок)
        Schema::create('tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_lesson_id')->constrained()->cascadeOnDelete();

            $table->string('type')->default('single'); // single, multiple, text
            $table->unsignedSmallInteger('pass_score')->default(70); // процент для прохождения
            $table->timestamps();
        });

        Schema::create('test_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_id')->constrained()->cascadeOnDelete();
            $table->text('question');
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('test_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_question_id')->constrained()->cascadeOnDelete();
            $table->text('answer');
            $table->boolean('is_correct')->default(false);
            $table->timestamps();
        });

        // Сертификаты
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->uuid('certificate_uuid')->unique();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->timestamp('issued_at');
            $table->string('pdf_path')->nullable(); // если храним PDF
            $table->timestamps();

            $table->unique(['course_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('test_answers');
        Schema::dropIfExists('test_questions');
        Schema::dropIfExists('tests');
        Schema::dropIfExists('lesson_progress');
        Schema::dropIfExists('course_enrollments');
        Schema::dropIfExists('lesson_teacher');
        Schema::dropIfExists('lesson_scriptures');
        Schema::dropIfExists('course_lessons');
        Schema::dropIfExists('course_topics');
        Schema::dropIfExists('courses');
    }
};
