/**
 * view_homework feedback modal logic.
 *
 * Provides openFeedbackModalExisting, closeFeedbackModal, goBackToSubmissionHistory
 * and the modal lifecycle bindings between the existing feedback modal and the
 * submission history modal (#modal1).
 */

// Function to open the existing feedback modal
function openFeedbackModalExisting(feedbackId) {
    console.log('Opening feedback modal for feedback ID:', feedbackId);

    // Hide approval box when opening modal
    var approvalBox = document.querySelector('.homework-approved-box');
    if (approvalBox) {
        approvalBox.style.display = 'none';
    }

    // Hide all feedback items first
    var feedbackItems = document.querySelectorAll('.feedback-item');
    feedbackItems.forEach(function (item) {
        item.style.display = 'none';
    });

    // Show only the feedback item that matches the feedbackId
    var selectedFeedbackItem = document.querySelector('.feedback-item[data-feedback-id="' + feedbackId + '"]');
    if (selectedFeedbackItem) {
        selectedFeedbackItem.style.display = 'block';
        console.log('Found feedback item:', selectedFeedbackItem);
    } else {
        console.error('Feedback item not found for ID:', feedbackId);
        // Show fallback message if feedback item not found
        var fallbackItem = document.querySelector('#existingFeedbackModal .list-group-item:last-child');
        if (fallbackItem && fallbackItem.textContent.includes('Ingen feedback')) {
            fallbackItem.style.display = 'block';
        }
    }

    // Function to actually open the feedback modal
    function openFeedbackModal() {
        console.log('openFeedbackModal called');

        var modalElement = document.getElementById('existingFeedbackModal');
        if (!modalElement) {
            console.error('Modal element not found');
            return;
        }

        // Clean up any existing backdrops first
        var allBackdrops = document.querySelectorAll('.modal-backdrop');
        console.log('Found', allBackdrops.length, 'existing backdrops');
        allBackdrops.forEach(function (backdrop) {
            backdrop.remove();
        });

        // Remove any modal-open class temporarily to clean up
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';

        // Remove show class from any other modals
        var otherModals = document.querySelectorAll('.modal.show');
        otherModals.forEach(function (modal) {
            if (modal.id !== 'existingFeedbackModal') {
                modal.classList.remove('show');
                modal.style.display = 'none';
                modal.setAttribute('aria-hidden', 'true');
            }
        });

        // Small delay to ensure cleanup is done
        setTimeout(function () {
            console.log('Opening modal now...');

            // First try Bootstrap API
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                try {
                    // Dispose any existing instance first
                    var existingInstance = bootstrap.Modal.getInstance(modalElement);
                    if (existingInstance) {
                        existingInstance.dispose();
                    }

                    // Create new instance and show
                    var modal = new bootstrap.Modal(modalElement, {
                        backdrop: true,
                        keyboard: true,
                        focus: true
                    });
                    modal.show();
                    console.log('Modal opened using Bootstrap API');

                    // Force show immediately as backup (Bootstrap sometimes doesn't show)
                    setTimeout(function () {
                        if (!modalElement.classList.contains('show') || modalElement.style.display === 'none') {
                            console.log('Force showing modal - Bootstrap did not show it');
                            forceShowModal();
                        } else {
                            console.log('Modal confirmed shown');
                            // Ensure backdrop exists
                            var backdrop = document.querySelector('.modal-backdrop');
                            if (!backdrop) {
                                backdrop = document.createElement('div');
                                backdrop.className = 'modal-backdrop fade show';
                                backdrop.style.zIndex = '1050';
                                document.body.appendChild(backdrop);
                            }
                        }
                    }, 100);
                } catch (e) {
                    console.error('Error with Bootstrap Modal:', e);
                    // Fall through to manual opening
                    forceShowModal();
                }
            } else {
                // Bootstrap not available, use manual opening
                console.log('Bootstrap not available, opening manually');
                forceShowModal();
            }
        }, 100);

        // Helper function to force show modal
        function forceShowModal() {
            modalElement.classList.add('show');
            modalElement.style.display = 'block';
            modalElement.setAttribute('aria-hidden', 'false');
            modalElement.style.zIndex = '1055';
            document.body.classList.add('modal-open');

            // Create backdrop
            var backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop fade show';
            backdrop.id = 'feedbackModalBackdrop';
            backdrop.style.zIndex = '1050';
            document.body.appendChild(backdrop);
            console.log('Modal opened manually');
        }
    }

    // First, close submission history modal if it's open
    var submissionHistoryModal = document.getElementById('modal1');
    if (submissionHistoryModal && submissionHistoryModal.classList.contains('show')) {
        console.log('Closing submission history modal first');

        // Force close submission history modal immediately
        submissionHistoryModal.classList.remove('show');
        submissionHistoryModal.style.display = 'none';
        submissionHistoryModal.setAttribute('aria-hidden', 'true');

        // Close via Bootstrap API if available
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var historyModal = bootstrap.Modal.getInstance(submissionHistoryModal);
            if (historyModal) {
                historyModal.hide();
            }
        }

        // Remove any backdrops from submission history modal
        var historyBackdrops = document.querySelectorAll('.modal-backdrop');
        historyBackdrops.forEach(function (backdrop) {
            backdrop.remove();
        });

        // Wait a moment for cleanup, then open feedback modal
        setTimeout(function () {
            openFeedbackModal();
        }, 200);
    } else {
        // No submission history modal open, open directly
        openFeedbackModal();
    }
}

// Function to close feedback modal properly
function closeFeedbackModal() {
    var feedbackModalElement = document.getElementById('existingFeedbackModal');
    if (feedbackModalElement) {
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var feedbackModal = bootstrap.Modal.getInstance(feedbackModalElement);
            if (feedbackModal) {
                feedbackModal.hide();
            }
        } else {
            // Fallback: manual close
            feedbackModalElement.classList.remove('show');
            feedbackModalElement.style.display = 'none';
            feedbackModalElement.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
            var backdrop = document.getElementById('feedbackModalBackdrop');
            if (backdrop) {
                backdrop.remove();
            }
            // Show approval box again
            var approvalBox = document.querySelector('.homework-approved-box');
            if (approvalBox) {
                approvalBox.style.display = 'block';
            }
        }
    }
}

// Function to go back to submission history modal
function goBackToSubmissionHistory() {
    console.log('Going back to submission history modal');

    // Close the feedback modal
    var feedbackModalElement = document.getElementById('existingFeedbackModal');
    if (feedbackModalElement) {
        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var feedbackModal = bootstrap.Modal.getInstance(feedbackModalElement);
            if (feedbackModal) {
                feedbackModal.hide();
            }
        } else {
            // Fallback: manual close
            feedbackModalElement.classList.remove('show');
            feedbackModalElement.style.display = 'none';
            feedbackModalElement.setAttribute('aria-hidden', 'true');
            var backdrop = document.getElementById('feedbackModalBackdrop');
            if (backdrop) {
                backdrop.remove();
            }
        }
    }

    // Small delay to ensure modal closes before opening the next one
    setTimeout(function () {
        // Open the submission history modal
        var submissionHistoryModal = document.getElementById('modal1');
        if (submissionHistoryModal) {
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                var modal = bootstrap.Modal.getOrCreateInstance(submissionHistoryModal);
                modal.show();
            } else {
                // Fallback: manual open
                submissionHistoryModal.classList.add('show');
                submissionHistoryModal.style.display = 'block';
                submissionHistoryModal.setAttribute('aria-hidden', 'false');
                document.body.classList.add('modal-open');
            }
        }
    }, 300);
}

// Clean up when modal is hidden
document.addEventListener('DOMContentLoaded', function () {
    var existingFeedbackModal = document.getElementById('existingFeedbackModal');
    if (existingFeedbackModal) {
        existingFeedbackModal.addEventListener('hidden.bs.modal', function () {
            console.log('Feedback modal hidden');

            // Hide all feedback items when modal closes
            var feedbackItems = document.querySelectorAll('.feedback-item');
            feedbackItems.forEach(function (item) {
                item.style.display = 'none';
            });

            // Remove manual backdrop if it exists
            var manualBackdrop = document.getElementById('feedbackModalBackdrop');
            if (manualBackdrop) {
                manualBackdrop.remove();
            }

            // Clean up body classes if no other modals are open
            var openModals = document.querySelectorAll('.modal.show');
            if (openModals.length === 0) {
                document.body.classList.remove('modal-open');
                document.body.style.overflow = '';
                document.body.style.paddingRight = '';

                // Show approval box again when all modals are closed
                var approvalBox = document.querySelector('.homework-approved-box');
                if (approvalBox) {
                    approvalBox.style.display = 'block';
                }
            }
        });

        // Also handle when modal is shown
        existingFeedbackModal.addEventListener('shown.bs.modal', function () {
            // Ensure approval box is hidden when modal is shown
            var approvalBox = document.querySelector('.homework-approved-box');
            if (approvalBox) {
                approvalBox.style.display = 'none';
            }
        });

        // Ensure backdrop closes modal when clicked
        existingFeedbackModal.addEventListener('click', function (e) {
            if (e.target === existingFeedbackModal) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    var modal = bootstrap.Modal.getInstance(existingFeedbackModal);
                    if (modal) {
                        modal.hide();
                    }
                } else {
                    // Fallback: manual close
                    existingFeedbackModal.classList.remove('show');
                    existingFeedbackModal.style.display = 'none';
                    existingFeedbackModal.setAttribute('aria-hidden', 'true');
                    document.body.classList.remove('modal-open');
                    var backdrop = document.getElementById('feedbackModalBackdrop');
                    if (backdrop) {
                        backdrop.remove();
                    }
                }
            }
        });
    }

    // Also handle submission history modal
    var submissionHistoryModal = document.getElementById('modal1');
    if (submissionHistoryModal) {
        submissionHistoryModal.addEventListener('shown.bs.modal', function () {
            // Hide approval box when submission history modal opens
            var approvalBox = document.querySelector('.homework-approved-box');
            if (approvalBox) {
                approvalBox.style.display = 'none';
            }
        });

        submissionHistoryModal.addEventListener('hidden.bs.modal', function () {
            // Show approval box again when submission history modal closes (if homework is approved)
            var approvalBox = document.querySelector('.homework-approved-box');
            if (approvalBox && !document.querySelector('#existingFeedbackModal.show')) {
                approvalBox.style.display = 'block';
            }
        });
    }
});
