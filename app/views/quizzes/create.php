@layout('app', ['title' => 'New quiz or exam'])
<?= component('ui/app-open', ['section' => 'quizzes', 'title' => 'New quiz or exam', 'subtitle' => 'Set the basics now. You add questions on the next screen.', 'crumbs' => ['Quizzes & exams' => '/quizzes', 'New' => null]]) ?>
<form action="/quizzes" method="POST" class="card p-6 space-y-5">
    <?php csrf(); ?>
    <?= component('ui/quiz-settings', ['courses' => $courses, 'course' => $course]) ?>
    <button class="btn btn-primary">Create and add questions</button>
</form>
<?= component('ui/app-close') ?>
