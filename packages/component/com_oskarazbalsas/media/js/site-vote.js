(function () {
    'use strict';

    function initialiseBallot() {
        const form = document.querySelector('.obalsas-ballot');

        if (!form) {
            return;
        }

        const questions = Array.from(form.querySelectorAll('[data-obalsas-multi-question]'));
        const rankingQuestions = Array.from(form.querySelectorAll('[data-obalsas-ranking-question]'));
        const allQuestions = Array.from(form.querySelectorAll('section.obalsas-question'));
        const mobileProgress = form.querySelector('.obalsas-mobile-active-progress');
        const mobileProgressTitle = mobileProgress?.querySelector('.obalsas-mobile-active-title');
        const mobileProgressCount = mobileProgress?.querySelector('.obalsas-mobile-active-count');
        const mobileProgressMaximum = mobileProgress?.querySelector('.obalsas-mobile-active-maximum');
        const mobileMedia = window.matchMedia('(max-width: 700px)');
        const submit = form.querySelector('button[type="submit"]');
        const overlay = document.getElementById('obalsas-too-many-overlay');
        const counterTemplate = overlay?.dataset.counterTemplate || 'Selected {selected} of {max}';
        const confirmOverlay = document.querySelector('.obalsas-confirm-overlay');
        const confirmSummary = confirmOverlay?.querySelector('.obalsas-confirm-summary');
        const confirmChange = confirmOverlay?.querySelector('.obalsas-confirm-change');
        const confirmSubmit = confirmOverlay?.querySelector('.obalsas-confirm-submit');
        let submissionConfirmed = false;

        const closeConfirmation = function () {
            confirmOverlay?.classList.remove('is-visible');
            confirmOverlay?.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('obalsas-confirm-open');
            submit?.focus();
        };

        const buildConfirmationSummary = function () {
            if (!confirmSummary) return;
            confirmSummary.innerHTML = '';

            allQuestions.forEach(function (question) {
                const block = document.createElement('section');
                const heading = document.createElement('h3');
                const list = document.createElement('ol');
                heading.textContent = question.dataset.mobileTitle
                    || question.querySelector('.obalsas-question-heading h2')?.textContent.trim()
                    || '';
                block.appendChild(heading);

                const ranked = Array.from(question.querySelectorAll('.obalsas-rank-select'))
                    .map(function (select) {
                        return {
                            position: Number.parseInt(select.value || '0', 10),
                            title: select.closest('.obalsas-option')?.querySelector('.obalsas-option-content strong')?.textContent.trim() || ''
                        };
                    })
                    .filter(function (item) { return item.position > 0; })
                    .sort(function (a, b) { return a.position - b.position; });
                const selected = Array.from(question.querySelectorAll('input[type="checkbox"]:checked, input[type="radio"]:checked'))
                    .map(function (input) {
                        return input.closest('.obalsas-option')?.querySelector('.obalsas-option-content strong')?.textContent.trim() || '';
                    })
                    .filter(Boolean);

                if (ranked.length) {
                    ranked.forEach(function (item) {
                        const row = document.createElement('li');
                        row.textContent = item.position + '. ' + item.title;
                        list.appendChild(row);
                    });
                } else if (selected.length) {
                    selected.forEach(function (selection) {
                        const row = document.createElement('li');
                        row.textContent = selection;
                        list.appendChild(row);
                    });
                } else {
                    const row = document.createElement('li');
                    row.textContent = confirmOverlay?.dataset.emptySelection || 'No selection';
                    row.classList.add('is-empty');
                    list.appendChild(row);
                }

                block.appendChild(list);
                confirmSummary.appendChild(block);
            });
        };

        const openConfirmation = function () {
            buildConfirmationSummary();
            confirmOverlay?.classList.add('is-visible');
            confirmOverlay?.setAttribute('aria-hidden', 'false');
            document.body.classList.add('obalsas-confirm-open');
            confirmSubmit?.focus();
        };

        const update = function () {
            let hasTooMany = false;

            questions.forEach(function (question) {
                const selected = question.querySelectorAll('input[type="checkbox"]:checked').length;
                const maximum = Number.parseInt(question.dataset.max || '0', 10);
                const counter = question.querySelector('.obalsas-selection-counter');
                const exceeded = maximum > 0 && selected > maximum;

                if (counter) {
                    counter.textContent = counterTemplate
                        .replace('{selected}', String(selected))
                        .replace('{max}', String(maximum));
                    counter.classList.toggle('is-over-limit', exceeded);
                }

                question.classList.toggle('is-over-limit', exceeded);
                hasTooMany = hasTooMany || exceeded;
            });

            rankingQuestions.forEach(function (question) {
                const rankSelects = Array.from(question.querySelectorAll('.obalsas-rank-select'));
                const selected = rankSelects
                    .filter(function (select) { return Number.parseInt(select.value || '0', 10) > 0; })
                    .length;
                const counter = question.querySelector('.obalsas-ranking-count');
                if (counter) counter.textContent = String(selected);

                rankSelects.forEach(function (select) {
                    const option = select.closest('.obalsas-option');
                    const isRanked = Number.parseInt(select.value || '0', 10) > 0;
                    option?.classList.toggle('is-ranked', isRanked);
                });
            });

            allQuestions.forEach(function (question) {
                let selected = 0;

                question.querySelectorAll('.obalsas-option').forEach(function (option) {
                    const rankSelect = option.querySelector('.obalsas-rank-select');
                    const input = option.querySelector('input[type="checkbox"], input[type="radio"]');
                    const isSelected = rankSelect
                        ? Number.parseInt(rankSelect.value || '0', 10) > 0
                        : Boolean(input?.checked);

                    option.classList.toggle('is-selected', isSelected);
                    if (isSelected) selected += 1;
                });

                question.dataset.mobileSelected = String(selected);
            });

            updateActiveMobileProgress();

            document.body.classList.toggle('obalsas-has-too-many', hasTooMany);

            if (overlay) {
                overlay.classList.toggle('is-visible', hasTooMany);
                overlay.setAttribute('aria-hidden', hasTooMany ? 'false' : 'true');
            }

            if (submit) {
                submit.disabled = hasTooMany;
                submit.setAttribute('aria-disabled', hasTooMany ? 'true' : 'false');
            }
        };

        let mobileHeaderOffset = 6;
        let activeProgressFrame = 0;

        const measureMobileHeader = function () {
            let bottom = 0;
            const candidates = document.querySelectorAll('header, nav, [class*="header"], [class*="navbar"]');

            candidates.forEach(function (element) {
                if (element.closest('.obalsas-site') || element === mobileProgress) return;
                const style = window.getComputedStyle(element);
                const rect = element.getBoundingClientRect();
                if ((style.position === 'fixed' || style.position === 'sticky')
                    && rect.top <= 2 && rect.bottom > 0 && rect.bottom < window.innerHeight * 0.4) {
                    bottom = Math.max(bottom, rect.bottom);
                }
            });

            mobileHeaderOffset = Math.max(6, Math.round(bottom) + 6);
            if (mobileProgress) mobileProgress.style.top = mobileHeaderOffset + 'px';
        };

        function updateActiveMobileProgress() {
            if (!mobileProgress || !mobileMedia.matches) {
                mobileProgress?.classList.remove('is-visible');
                mobileProgress?.setAttribute('aria-hidden', 'true');
                return;
            }

            const anchor = mobileHeaderOffset + mobileProgress.offsetHeight + 10;
            const visibleQuestions = allQuestions.filter(function (question) {
                const rect = question.getBoundingClientRect();
                return rect.bottom > anchor && rect.top < window.innerHeight;
            });
            const active = visibleQuestions.find(function (question) {
                const rect = question.getBoundingClientRect();
                return rect.top <= anchor && rect.bottom > anchor;
            }) || visibleQuestions.sort(function (a, b) {
                return Math.abs(a.getBoundingClientRect().top - anchor)
                    - Math.abs(b.getBoundingClientRect().top - anchor);
            })[0];

            if (!active) {
                mobileProgress.classList.remove('is-visible');
                mobileProgress.setAttribute('aria-hidden', 'true');
                return;
            }

            if (mobileProgressTitle) mobileProgressTitle.textContent = active.dataset.mobileTitle || '';
            if (mobileProgressCount) mobileProgressCount.textContent = active.dataset.mobileSelected || '0';
            if (mobileProgressMaximum) mobileProgressMaximum.textContent = active.dataset.mobileMaximum || '1';
            mobileProgress.classList.add('is-visible');
            mobileProgress.setAttribute('aria-hidden', 'false');
            if (overlay) {
                const messageTop = mobileHeaderOffset + mobileProgress.offsetHeight + 12;
                overlay.style.setProperty('--obalsas-mobile-overlay-top', Math.round(messageTop) + 'px');
            }
        }

        const queueActiveMobileProgress = function () {
            if (activeProgressFrame) return;
            activeProgressFrame = window.requestAnimationFrame(function () {
                activeProgressFrame = 0;
                updateActiveMobileProgress();
            });
        };

        questions.forEach(function (question) {
            question.addEventListener('change', update);
        });
        rankingQuestions.forEach(function (question) {
            question.addEventListener('change', function (event) {
                const select = event.target.closest('.obalsas-rank-select');
                if (!select || select.value === '0') {
                    update();
                    return;
                }
                question.querySelectorAll('.obalsas-rank-select').forEach(function (other) {
                    if (other !== select && other.value === select.value) other.value = '0';
                });
                update();
            });
        });
        form.addEventListener('change', update);
        window.addEventListener('scroll', queueActiveMobileProgress, {passive: true});
        window.addEventListener('resize', function () {
            measureMobileHeader();
            queueActiveMobileProgress();
        });
        mobileMedia.addEventListener?.('change', function () {
            measureMobileHeader();
            queueActiveMobileProgress();
        });

        form.addEventListener('submit', function (event) {
            update();

            if (document.body.classList.contains('obalsas-has-too-many')) {
                event.preventDefault();
                return;
            }

            const incomplete = questions.some(function (question) {
                const selected = question.querySelectorAll('input[type="checkbox"]:checked').length;
                const minimum = Number.parseInt(question.dataset.min || '0', 10);
                return selected < minimum;
            });

            if (incomplete) {
                event.preventDefault();
                window.alert(form.dataset.selectionRequiredMessage || 'Select the required number of choices.');
                return;
            }

            const incompleteRanking = rankingQuestions.some(function (question) {
                const required = Number.parseInt(question.dataset.requiredRanks || '0', 10);
                const positions = Array.from(question.querySelectorAll('.obalsas-rank-select'))
                    .map(function (select) { return Number.parseInt(select.value || '0', 10); })
                    .filter(function (value) { return value > 0; });
                return positions.length !== required || new Set(positions).size !== required;
            });

            if (incompleteRanking) {
                event.preventDefault();
                window.alert(form.dataset.rankingRequiredMessage || 'Complete the candidate ranking.');
                return;
            }

            if (!submissionConfirmed) {
                event.preventDefault();
                openConfirmation();
                return;
            }

            if (submit) {
                submit.disabled = true;
                submit.setAttribute('aria-disabled', 'true');
                submit.textContent = submit.dataset.submittingLabel || '...';
            }
        });

        confirmChange?.addEventListener('click', closeConfirmation);
        confirmSubmit?.addEventListener('click', function () {
            submissionConfirmed = true;
            confirmOverlay?.classList.remove('is-visible');
            confirmOverlay?.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('obalsas-confirm-open');
            form.requestSubmit(submit || undefined);
        });
        confirmOverlay?.addEventListener('click', function (event) {
            if (event.target === confirmOverlay) closeConfirmation();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && confirmOverlay?.classList.contains('is-visible')) {
                closeConfirmation();
            }
        });

        measureMobileHeader();
        update();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialiseBallot);
    } else {
        initialiseBallot();
    }
}());
