<section class="hero">
    <div class="hero-inner">
        <span class="badge"><?= $this->e($this->t('blog.badge')) ?></span>
        <h1><?= $this->e($this->t('blog.hero_title')) ?></h1>
        <p><?= $this->e($this->t('blog.hero_subtitle')) ?></p>
    </div>
</section>

<section class="container" aria-labelledby="smoke-heading">
    <div class="card">
        <h2 id="smoke-heading"><?= $this->e($this->t('smoke.title')) ?></h2>
        <p><?= $this->e($this->t('smoke.subtitle')) ?></p>
        <ul class="status-list">
            <li class="status-item">
                <span><?= $this->e($this->t('smoke.database')) ?></span>
                <strong><?= $this->e(!empty($isHealthy) ? $this->t('smoke.status_healthy') : $this->t('smoke.status_degraded')) ?></strong>
            </li>
            <li class="status-item">
                <span><?= $this->e($this->t('smoke.migrations')) ?></span>
                <strong><?= $this->e($migrations !== [] ? implode(', ', $migrations) : '-') ?></strong>
            </li>
            <li class="status-item">
                <span><?= $this->e($this->t('smoke.current_locale')) ?></span>
                <strong><?= $this->e($this->locale()->label() . ' (' . $this->locale()->value . ')') ?></strong>
            </li>
            <li class="status-item">
                <span><?= $this->e($this->t('smoke.sample_date')) ?></span>
                <strong><?= $this->e($sampleDate ?? '') ?></strong>
            </li>
        </ul>
        <a class="btn-primary" href="/health"><?= $this->e($this->t('smoke.health_link')) ?></a>
    </div>
</section>
