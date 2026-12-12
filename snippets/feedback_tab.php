<?php
/**
 * snippets/feedback_tab.php
 * Floating feedback tab for child-app — own copy, consistent with child-app styling.
 * Posts to child-app's own API endpoint.
 */
if (empty($_SESSION['user_id'])) return;
?>

<!-- Floating feedback trigger tab. Lower third of the screen by default (owner 2026-12-11: "get the
     feedback to the lower third of the vh by default"): centred at 80vh, capped so it stays above a
     phone tab bar (~84px) on short screens. -->
<button type="button" id="feedbackTabTrigger" class="btn btn-primary shadow"
        data-bs-toggle="offcanvas" data-bs-target="#feedbackOffcanvas"
        style="position:fixed; right:0; top:min(80vh, calc(100vh - 170px)); transform:translateX(calc(50% - 0.75em)) translateY(-50%) rotate(-90deg);
               z-index:1040; border-radius:0.375rem 0.375rem 0 0; padding:0.2rem 1rem 1rem 1rem; font-size:0.85rem; letter-spacing:0.03em;">
    <i class="bi bi-chat-left-text me-1"></i>Feedback
</button>

<!-- Feedback offcanvas panel -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="feedbackOffcanvas" style="width:360px;">
    <div class="offcanvas-header border-bottom">
        <h6 class="offcanvas-title"><i class="bi bi-chat-left-text me-2"></i>Send Feedback</h6>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <div id="fbTabFormContainer">
            <div class="mb-3">
                <label class="form-label fw-semibold">Type</label>
                <div class="btn-group w-100" role="group">
                    <input type="radio" class="btn-check" name="fbTab_type" id="fbTabTypeBug" value="bug">
                    <label class="btn btn-outline-danger btn-sm" for="fbTabTypeBug"><i class="bi bi-bug me-1"></i>Bug</label>

                    <input type="radio" class="btn-check" name="fbTab_type" id="fbTabTypeSuggestion" value="suggestion">
                    <label class="btn btn-outline-primary btn-sm" for="fbTabTypeSuggestion"><i class="bi bi-lightbulb me-1"></i>Suggestion</label>

                    <input type="radio" class="btn-check" name="fbTab_type" id="fbTabTypeGeneral" value="general" checked>
                    <label class="btn btn-outline-secondary btn-sm" for="fbTabTypeGeneral"><i class="bi bi-chat me-1"></i>General</label>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Your Feedback</label>
                <textarea class="form-control" id="fbTabMessage" rows="5" placeholder="Tell us what you think..."></textarea>
            </div>
            <div class="mb-3">
                <small class="text-muted d-block">
                    <i class="bi bi-geo-alt me-1"></i>Page: <span id="fbTabPageUrl" class="text-break"></span>
                </small>
            </div>
            <button class="btn btn-primary w-100" id="fbTabSubmitBtn">
                <i class="bi bi-send me-1"></i>Submit Feedback
            </button>
        </div>
        <div id="fbTabSuccessContainer" style="display:none;" class="text-center py-5">
            <i class="bi bi-check-circle text-success" style="font-size:3rem;"></i>
            <h5 class="mt-3">Thank you!</h5>
            <p class="text-muted">Your feedback has been received.</p>
            <button class="btn btn-outline-primary btn-sm" id="fbTabResetBtn">Send More</button>
        </div>
    </div>
</div>

<script<?= function_exists('wn_csp_nonce_attr') ? ' ' . wn_csp_nonce_attr() : '' ?>>
// Which screen the feedback is about. In the phone app every screen lives at index.html and the
// screen is the hash route (#/split?id=3), so the route wins; on the web it is ?page=, then the file.
// (owner 2026-12-12: "feedback does not capture the actual page you are on, I'm on split and it just
// says index.html"; fixed in child-app so every new app gets it.)
function fbCurrentPage() {
    var route = '';
    var m = /^#\/([A-Za-z0-9_-]+)/.exec(window.location.hash || '');
    if (m) route = window.location.hash;
    var url = new URL(window.location.href);
    var page = m ? m[1] : (url.searchParams.get('page') || url.pathname.split('/').pop().replace(/\.(php|html?)$/, '') || 'home');
    if (page === 'index') page = 'home';
    return { page: page, route: route, url: window.location.href };
}
(function() {
    // Show current page URL when offcanvas opens
    function updateFbPageUrl() {
        var el = document.getElementById('fbTabPageUrl');
        if (el) {
            var here = fbCurrentPage();
            el.textContent = here.page;
            el.title = here.url;
        }
    }
    var oc = document.getElementById('feedbackOffcanvas');
    if (oc) {
        oc.addEventListener('show.bs.offcanvas', updateFbPageUrl);
    }
    updateFbPageUrl();
})();

function submitFeedbackTab() {
    var message = document.getElementById('fbTabMessage').value.trim();
    if (!message) {
        document.getElementById('fbTabMessage').classList.add('is-invalid');
        return;
    }
    document.getElementById('fbTabMessage').classList.remove('is-invalid');

    var typeEl = document.querySelector('input[name="fbTab_type"]:checked');
    var type = typeEl ? typeEl.value : 'general';

    var btn = document.getElementById('fbTabSubmitBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Sending...';

    apiPost('submitUserFeedback', {
        feedback_type: type,
        message: message,
        page_url: window.location.href,
        // route/where: core shows these as "Route:" / "Where:" in the change request and the builder task.
        context_json: JSON.stringify((function () { var h = fbCurrentPage(); return { where: h.page, route: h.route, url: h.url,
            viewport_w: window.innerWidth, viewport_h: window.innerHeight }; })())
    }, function (json) {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-send me-1"></i>Submit Feedback';
        if (json.error) {
            if (typeof showToast === 'function') showToast('danger', json.error);
            else alert(json.error);
            return;
        }
        document.getElementById('fbTabFormContainer').style.display = 'none';
        document.getElementById('fbTabSuccessContainer').style.display = '';
        if (typeof showToast === 'function') showToast('success', 'Thank you for your feedback!');
    });
}

function resetFeedbackTab() {
    document.getElementById('fbTabMessage').value = '';
    document.getElementById('fbTabTypeGeneral').checked = true;
    document.getElementById('fbTabFormContainer').style.display = '';
    document.getElementById('fbTabSuccessContainer').style.display = 'none';
    // Refresh the page URL in case they navigated
    var el = document.getElementById('fbTabPageUrl');
    if (el) {
        var here = fbCurrentPage();
        el.textContent = here.page;
        el.title = here.url;
    }
}
document.getElementById('fbTabSubmitBtn').addEventListener('click', submitFeedbackTab);
document.getElementById('fbTabResetBtn').addEventListener('click', resetFeedbackTab);
</script>
