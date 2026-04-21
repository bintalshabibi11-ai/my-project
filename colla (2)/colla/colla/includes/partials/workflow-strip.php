<?php
/**
 * Step links: Subjects → Planner → Study log. Set $workflowStep before include:
 * 'home' (dashboard, JS may mark progress), 'subjects', or 'planner'.
 */
declare(strict_types=1);
/** @var string $workflowStep One of: home, subjects, planner */
$workflowStep = isset($workflowStep) && is_string($workflowStep) ? $workflowStep : 'home';
?>
<nav class="workflow-track mb-4<?php echo $workflowStep === 'home' ? ' workflow-track--dashboard' : ''; ?>" aria-label="Study workflow">
    <ol class="workflow-track__list">
        <li class="workflow-track__item" data-wf-step="subjects"<?php echo $workflowStep === 'subjects' ? ' aria-current="step"' : ''; ?>>
            <a class="workflow-track__link" href="subjects.php">
                <span class="workflow-track__num" aria-hidden="true">1</span>
                <span class="workflow-track__text">
                    <span class="workflow-track__label">Subjects</span>
                    <span class="workflow-track__hint">Modules &amp; exams</span>
                </span>
            </a>
        </li>
        <li class="workflow-track__item" data-wf-step="planner"<?php echo $workflowStep === 'planner' ? ' aria-current="step"' : ''; ?>>
            <a class="workflow-track__link" href="planner.php">
                <span class="workflow-track__num" aria-hidden="true">2</span>
                <span class="workflow-track__text">
                    <span class="workflow-track__label">Planner</span>
                    <span class="workflow-track__hint">Week &amp; priorities</span>
                </span>
            </a>
        </li>
        <li class="workflow-track__item" data-wf-step="log">
            <a class="workflow-track__link" href="planner.php#study-timer-panel">
                <span class="workflow-track__num" aria-hidden="true">3</span>
                <span class="workflow-track__text">
                    <span class="workflow-track__label">Study &amp; log</span>
                    <span class="workflow-track__hint">Timer &amp; history</span>
                </span>
            </a>
        </li>
    </ol>
</nav>
