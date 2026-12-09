<?php
/*
 * Select Partners screen, used by agenda.php and shared_opps.php. Include it right after the filter bar form and
 * before the list: displayMessage(opportunity_id), called by the Share button in the bid details (opportunity_details.php,
 * shown only on pages that include this file), hides everything below it (the list)
 * and shows this screen in its place; Cancel brings the list back. The menu and filter bar are not touched.
 *
 * The Partners dropdown and the email editor are filled from ajax_vehicle_partners.php. The dropdown lists every partner with an
 * email; its search box filters by company, first / last name or email, and selections are kept while searching.
 * Each share is saved with one of the partner's vehicle / domain links (one matching the bid where possible), or "Other" without links.
 * Posts to forward_managers.php: opportunityId, managers[] ("partner_id|vehicle_id|domain_id"), email_subject, email_content (HTML),
 * include_link (1 = add the partner's bid_view.php link to the email; the box is hidden for now), attachments[] (.pdf / .docx files).
 * "+ Add Contact" opens a window (name, email, company) that saves a new partner contact under the "Other" vehicle; the + icon on a
 * partner row opens it with that company filled in, and the new contact gets the clicked contact's vehicles and domains. Saved through
 * ajax_add_partner.php, then lists and selects them here.
 */
include_once(__DIR__ . '/shared_opportunities.php');   // attachment limits (SO_ATTACH_*, so_mb)
// One multi-select dropdown; its options are filled by the script below.
function sp_dropdown($key, $label, $extra = '')
{
	echo "<div class='sp-filter' data-key='$key'>
		<div class='sp-label-row'><span class='sp-label' id='sp_label_$key'>$label</span>$extra</div>
		<button type='button' class='sp-open' aria-expanded='false' aria-labelledby='sp_label_$key sp_open_$key' id='sp_open_$key'></button>
		<div class='sp-panel'>" . ($key === 'partners' ? "
			<div class='sp-search'><input type='text' id='sp_search' maxlength='128' autocomplete='off' placeholder='Search all partners: name, email or company' aria-label='Search all partners by name, email or company'></div>" : '') . "
			<div class='sp-tools'><button type='button' class='select_color' data-all='1'>All</button><button type='button' class='select_color' data-all='0'>None</button></div>
			<div class='sp-options'></div>
		</div>
	</div>";
}
?>
<style>
html { overflow-y: scroll; }   /* keep the scrollbar, so the menu does not move when the list is swapped for this shorter screen */
/* Share button in the bid details (opportunity_details.php). It is hidden there and shown only on pages with this screen. */
.sp-detail-share-row { display: block !important; line-height: 0; }   /* sits left of the Edit pencil in the "Add to my favorites" row */
.sp-detail-share { display: inline-block; border: 1px solid transparent; border-radius: 4px; padding: 1px; background: none; line-height: 0; cursor: pointer; }
.sp-detail-share:hover, .sp-detail-share:focus { background: #eef1fa; border-color: #c9d1ee; outline: none; }
.sp-detail-share img { display: block; width: 25px; height: 25px; }
#share_screen { display: none; width: 96%; margin: 0 2% 30px; box-sizing: border-box; font-family: 'Segoe UI', Arial, sans-serif; color: #333; }
#share_screen *, #share_screen *::before { box-sizing: border-box; }
.sp-hidden { display: none !important; }
.sp-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 8px 14px; background: #354b9b; color: #fff; }
.sp-head h3 { margin: 0; font-size: 16px; font-weight: 700; }
.sp-btn { border: 1px solid #354b9b; border-radius: 4px; padding: 7px 22px; background: #354b9b; color: #fff; font: 700 14px 'Segoe UI', Arial, sans-serif; cursor: pointer; }
.sp-btn:hover:not(:disabled) { background: #2a3c7c; }
.sp-btn:disabled { opacity: .55; cursor: default; }
.sp-head .sp-btn { flex: none; padding: 4px 16px; background: #fff; color: #354b9b; }
.sp-head .sp-btn:hover { background: #e8ebf5; }
.sp-body { padding: 14px; background: #fff; border: 1px solid #c4c5c8; border-top: 0; box-shadow: 0 3px 6px 0 rgba(0,0,0,.35); }
.sp-top { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 12px 24px; }
.sp-opp { flex: 1 1 320px; min-width: 0; font-size: 14px; overflow-wrap: anywhere; }
.sp-opp-title { padding-top: 6px; line-height: 1.45; }
.sp-filters { position: relative; z-index: 1; flex: 0 1 460px; min-width: 0; }
@media (max-width: 760px) { .sp-filters { flex-basis: 100%; } }
.sp-subject { margin-top: 16px; }
.sp-recipients { margin-top: 16px; }
.sp-recipients-count { color: #6b7280; font-weight: normal; }
.sp-recipients-scroll { max-height: 190px; overflow-y: auto; border: 1px solid #d9dde8; border-radius: 4px; }
.sp-recipients table { width: 100%; border-collapse: collapse; font-size: 14px; }
.sp-recipients th { position: sticky; top: 0; padding: 6px 10px; background: #eef1fa; color: #354b9b; font-size: 13px; font-weight: 700; text-align: left; border-bottom: 1px solid #d9dde8; }
.sp-recipients td { padding: 5px 10px; border-top: 1px solid #eceef4; color: #222; overflow-wrap: anywhere; }
.sp-recipients tbody tr:first-child td { border-top: 0; }
@media (max-width: 640px) {
	.sp-recipients thead { display: none; }
	.sp-recipients tr { display: block; padding: 6px 0; border-top: 1px solid #eceef4; }
	.sp-recipients tbody tr:first-child { border-top: 0; }
	.sp-recipients td { display: block; padding: 1px 10px; border: 0; }
	.sp-recipients td::before { content: attr(data-label) ": "; color: #6b7280; font-size: 12px; }
}
#sp_subject { display: block; width: 100%; height: 34px; margin: 0; padding: 0 10px; border: 1px solid #b9bfd0; border-radius: 4px; background: #fff; color: #222; font: 14px 'Segoe UI', Arial, sans-serif; }
#sp_subject:focus { border-color: #354b9b; outline: 2px solid #c9d1ee; }
#sp_subject[aria-invalid='true'] { border-color: #d00000; }
.sp-filter { position: relative; min-width: 0; }
.sp-label { display: block; margin: 0 0 4px; font-size: 13px; font-weight: 700; color: #354b9b; }
.sp-label-row { display: flex; align-items: flex-end; justify-content: space-between; gap: 8px; min-height: 26px; }
#sp_add { flex: none; margin: 0 0 4px; padding: 1px 10px 2px; background: #fff; color: #354b9b; font-size: 13px; }
#sp_add:hover:not(:disabled) { background: #e8ebf5; }
.sp-open { display: block; width: 100%; height: 34px; padding: 0 30px 0 10px; position: relative; border: 1px solid #b9bfd0; border-radius: 4px; background: #fff; color: #222;
	font: 14px 'Segoe UI', Arial, sans-serif; text-align: left; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; cursor: pointer; }
.sp-open::before { content: ''; position: absolute; right: 12px; top: 13px; border: 5px solid transparent; border-top-color: #354b9b; border-bottom: 0; }
.sp-open:disabled { background: #f3f4f7; color: #6b7280; cursor: default; }
.sp-open:disabled::before { border-top-color: #b9bfd0; }
.sp-open[aria-expanded='true'], .sp-open:focus { border-color: #354b9b; outline: 2px solid #c9d1ee; }
.sp-panel { display: none; position: absolute; left: 0; right: 0; top: 100%; margin-top: 3px; background: #fff; border: 1px solid #b9bfd0; border-radius: 4px; box-shadow: 0 6px 16px rgba(0,0,0,.22); }
.sp-tools { display: flex; gap: 6px; padding: 6px 8px; border-bottom: 1px solid #e3e6ef; }
.sp-tools button { padding: 1px 10px 2px; border-radius: 5px; font-size: 12px; cursor: pointer; }
.sp-search { padding: 8px 8px 2px; }
#sp_search { display: block; width: 100%; height: 32px; margin: 0; padding: 0 10px; border: 1px solid #b9bfd0; border-radius: 4px; background: #fff; color: #222; font: 14px 'Segoe UI', Arial, sans-serif; }
#sp_search:focus { border-color: #354b9b; outline: 2px solid #c9d1ee; }
.sp-none { padding: 8px 10px; font-size: 13px; color: #555; overflow-wrap: anywhere; }
.sp-email { display: block; font-size: 12px; color: #6b7280; }
.sp-options { max-height: 260px; overflow-y: auto; padding: 4px 0; }
.sp-options label { display: flex; align-items: center; gap: 8px; margin: 0; padding: 5px 10px; font-size: 14px; font-weight: normal; cursor: pointer; overflow-wrap: anywhere; }
.sp-options label:hover { background: #eef1fa; }
.sp-options input { flex: none; width: 16px; height: 16px; margin: 0; }
.sp-contact { color: #6b7280; }
.sp-add-contact { flex: none; margin-left: auto; padding: 2px; border: 1px solid transparent; border-radius: 4px; background: none; line-height: 0; cursor: pointer; }
.sp-add-contact:hover, .sp-add-contact:focus { background: #fff; border-color: #c9d1ee; outline: none; }
.sp-add-contact img { display: block; width: 18px; height: 18px; }
.sp-shared-tag + .sp-add-contact { margin-left: 6px; }
/* The + icon shows when the mouse is over the contact (or the row has keyboard focus); always on touch screens. */
.sp-options label .sp-add-contact { visibility: hidden; }
.sp-options label:hover .sp-add-contact, .sp-options label:focus-within .sp-add-contact { visibility: visible; }
@media (hover: none) { .sp-options label .sp-add-contact { visibility: visible; } }
.sp-shared-tag { margin-left: auto; }
.sp-shared-tag { flex: none; padding: 1px 8px; border-radius: 10px; background: #e3f4e8; color: #1e7b3c; font-size: 12px; font-weight: 600; }
.sp-error { margin: 10px 0 0; color: #d00000; font-weight: 600; font-size: 14px; }
.sp-done { margin: 10px 0 0; color: #1e7b3c; font-weight: 600; font-size: 14px; }
.sp-mail { margin-top: 16px; }
.sp-mail .sp-note { margin: 0 0 6px; font-size: 13px; color: #555; }
#sp_content { width: 100%; }
.sp-check { display: flex; align-items: flex-start; gap: 8px; margin: 14px 0 0; font-size: 14px; font-weight: normal; cursor: pointer; }
.sp-check input { flex: none; width: 16px; height: 16px; margin: 2px 0 0; }
.sp-check-note { color: #6b7280; font-size: 13px; }
.sp-attach { margin-top: 14px; }
.sp-attach .sp-check-note { font-weight: normal; }
#sp_attach_btn { padding: 5px 14px; font-size: 13px; background: #fff; color: #354b9b; }
#sp_attach_btn:hover { background: #e8ebf5; }
#sp_attach_btn .fa { padding: 0; margin-right: 4px; color: inherit; }
.sp-files { margin: 8px 0 0; padding: 0; list-style: none; }
.sp-files li { display: flex; align-items: center; gap: 8px; max-width: 560px; margin: 0 0 4px; padding: 5px 8px; border: 1px solid #e3e6ef; border-radius: 4px; background: #f8f9fc; font-size: 14px; }
.sp-files .fa { flex: none; padding: 0; font-size: 16px; }
.sp-file-name { flex: 1; min-width: 0; overflow-wrap: anywhere; }
.sp-file-size { flex: none; color: #6b7280; font-size: 12px; }
.sp-file-remove { flex: none; border: 0; background: none; color: #b03a2e; font-size: 20px; line-height: 1; cursor: pointer; padding: 0 4px; }
.sp-file-remove:hover { color: #7f1d1d; }
.sp-actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
.sp-actions .sp-plain { background: #fff; color: #354b9b; }
.sp-actions .sp-plain:hover { background: #e8ebf5; }
.sp-result { margin: 12px auto 0; max-width: 720px; padding: 10px 14px; border-radius: 4px; text-align: center; font-size: 14px; line-height: 1.5; overflow-wrap: anywhere; }
.sp-result:empty { display: none; }
.sp-result h4 { margin: 0 0 4px; font-size: 16px; font-weight: 700; }
.sp-result p { margin: 0; }
.sp-result-ok { background: #e3f4e8; color: #1e7b3c; }
.sp-result-warn { background: #fff8e6; color: #9a6700; }
.sp-result-error { background: #fdecea; color: #b03a2e; }
#sp_add_dialog { position: fixed; inset: 0; width: 100%; height: 100%; max-width: none; max-height: none; margin: 0; padding: 40px 12px; border: 0; background: rgba(20,28,60,.5); overflow: auto; }
#sp_add_dialog::backdrop { background: none; }
#sp_add_form { max-width: 680px; margin: 0 auto; background: #fff; border-radius: 4px; box-shadow: 0 8px 30px rgba(0,0,0,.4); }
.sp-fields { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 16px; padding: 14px; }
.sp-wide { grid-column: 1 / -1; }
.sp-fields .sp-label-row { min-height: 0; }
.sp-fields input[type='text'], .sp-fields input[type='email'] { display: block; width: 100%; height: 34px; margin: 0; padding: 0 10px; border: 1px solid #b9bfd0; border-radius: 4px; background: #fff; color: #222; font: 14px 'Segoe UI', Arial, sans-serif; }
.sp-fields input[type='text']:focus, .sp-fields input[type='email']:focus { border-color: #354b9b; outline: 2px solid #c9d1ee; }
.sp-fields input[aria-invalid='true'] { border-color: #d00000; }
.sp-fields .sp-options { max-height: 190px; }
.sp-req { color: #d00000; }
.sp-field-error { margin-top: 3px; color: #d00000; font-size: 13px; }
.sp-field-error:empty { display: none; }
.sp-fields .sp-note { margin: 0; font-size: 13px; color: #555; }
.sp-dialog-actions { display: flex; justify-content: flex-end; gap: 10px; padding: 0 14px 14px; }
.sp-dialog-actions .sp-plain { background: #fff; color: #354b9b; }
.sp-dialog-actions .sp-plain:hover:not(:disabled) { background: #e8ebf5; }
@media (max-width: 640px) { .sp-open { padding-left: 6px; font-size: 13px; } }
</style>

<div id="share_screen">
	<div class="sp-head">
		<h3>Select Partners</h3>
		<button type="button" class="sp-btn" id="sp_cancel">Cancel</button>
	</div>
	<form class="sp-body" id="sp_form" method="POST" action="forward_managers.php">
		<input type="hidden" name="opportunityId" id="sp_opp_id">
		<div id="sp_selected"></div>
		<div class="sp-top">
			<div class="sp-opp">
				<div class="sp-label-row"><span class="sp-label">Opportunity</span></div>
				<div class="sp-opp-title" id="sp_title"></div>
			</div>
			<div class="sp-filters">
				<?php
				sp_dropdown('partners', 'Partners', "<button type='button' class='sp-btn' id='sp_add'>+ Add Contact</button>");
				?>
			</div>
		</div>
		<div class="sp-done" id="sp_done" role="status"></div>
		<div class="sp-error" id="sp_error" role="alert" style="display:none;"></div>

		<div class="sp-recipients" id="sp_recipients" style="display:none;">
			<span class="sp-label">Selected Partners <span class="sp-recipients-count" id="sp_recipients_count"></span></span>
			<div class="sp-recipients-scroll">
				<table>
					<thead><tr><th>Partner</th><th>Contact Person</th><th>Email</th></tr></thead>
					<tbody></tbody>
				</table>
			</div>
		</div>
		<div class="sp-subject">
			<label class="sp-label" for="sp_subject">Email Subject</label>
			<input type="text" name="email_subject" id="sp_subject" maxlength="250" autocomplete="off">
		</div>
		<div class="sp-mail">
			<span class="sp-label">Email Body</span>
			<p class="sp-note">Changes made here go into this email only; the opportunity itself is not changed. The greeting, title, due dates and your name are added automatically.</p>
			<textarea name="email_content" id="sp_content" rows="18"></textarea>
		</div>
		<div class="sp-attach">
			<span class="sp-label" id="sp_attach_label">Attachments <span class="sp-check-note">(optional, .pdf or .docx)</span></span>
			<input type="file" id="sp_files" multiple accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="sp-hidden" aria-labelledby="sp_attach_label">
			<button type="button" class="sp-btn sp-plain" id="sp_attach_btn"><i class="fa fa-paperclip"></i> Attach files</button>
			<ul class="sp-files" id="sp_file_list"></ul>
			<div class="sp-field-error" id="sp_attach_error" role="alert"></div>
		</div>
		<!-- Hidden for now (kept for later): link to the public bid details page (bid_view.php) in each partner's email. -->
		<label class="sp-check" style="display:none;"><input type="checkbox" name="include_link" value="1" id="sp_include_link">
			Include a link to the bid details page in the email <span class="sp-check-note">(each partner gets their own link that only works for this bid)</span></label>
		<div class="sp-actions">
			<button type="submit" class="sp-btn" id="sp_send">Send to Partners</button>
			<button type="button" class="sp-btn sp-plain" id="sp_close">Close</button>
		</div>
		<div class="sp-result" id="sp_result" role="status" aria-live="polite"></div>
	</form>

	<dialog id="sp_add_dialog" aria-labelledby="sp_add_title">
		<form id="sp_add_form" novalidate autocomplete="off">
			<div class="sp-head"><h3 id="sp_add_title">Add Contact</h3></div>
			<div class="sp-fields">
				<?php foreach (array('first_name' => array('First Name', 60), 'last_name' => array('Last Name', 60), 'email' => array('Email ID', 64), 'company_name' => array('Company Name', 128)) as $sp_name => $sp_field) { ?>
				<div>
					<label class="sp-label" for="sp_new_<?php echo $sp_name; ?>"><?php echo $sp_field[0], $sp_name !== 'company_name' ? ' <span class="sp-req">*</span>' : ' (optional)'; ?></label>
					<input type="<?php echo $sp_name === 'email' ? 'email' : 'text'; ?>" name="<?php echo $sp_name; ?>" id="sp_new_<?php echo $sp_name; ?>" maxlength="<?php echo $sp_field[1]; ?>" aria-describedby="sp_err_<?php echo $sp_name; ?>">
					<div class="sp-field-error" id="sp_err_<?php echo $sp_name; ?>"></div>
				</div>
				<?php } ?>
				<div class="sp-field-error sp-wide" id="sp_err_mapping" role="alert"></div>
				<div class="sp-field-error sp-wide" id="sp_err_general" role="alert"></div>
			</div>
			<div class="sp-dialog-actions">
				<button type="button" class="sp-btn sp-plain" id="sp_add_cancel">Cancel</button>
				<button type="submit" class="sp-btn" id="sp_add_save">Save Contact</button>
			</div>
		</form>
	</dialog>
</div>

<script>
(function () {
	var editorUrl = "<?php echo $baseurl; ?>/tinymce";
	var data = null;                                              // answer of ajax_vehicle_partners.php
	var chosen = { partners: [] };    // selected ids
	var options = { partners: [] };   // what the dropdown lists: {id, name, contact, email, shared, value}
	var search = "", results = [];                                // Partners search box: its text, and the partners listed for it
	var listScroll = 0, request = 0, saving = false, $hidden = $();
	var addDialog = document.getElementById("sp_add_dialog");

	function filterBox(key) { return $("#share_screen .sp-filter[data-key='" + key + "']"); }
	function has(list, id) { return list.indexOf(id) !== -1; }
	function byName(a, b) { return a.name.localeCompare(b.name, undefined, { numeric: true }); }
	function showError(text) { $("#sp_error").text(text).toggle(text !== ""); if (text) { showDone(""); } }
	function showDone(text) { $("#sp_done").text(text).toggle(text !== ""); }

	/* ---- Dropdown contents ---- */
	// Every partner with an email, each once. Partners without vehicle links need the "Other" vehicle to be saved under.
	function partnerOptions() {
		var linked = {}, other = otherVehicle(), list = [];
		data.links.forEach(function (l) { linked[l[2]] = true; });
		$.each(data.partners, function (id, p) {
			id = Number(id);
			if (!p.email || !(linked[id] || other)) { return; }
			var link = bestLink(id);
			list.push({ id: id, name: p.name, contact: p.contact, email: p.email, shared: p.shared, value: id + "|" + link[0] + "|" + link[1] });
		});
		return list.sort(byName);
	}
	// The vehicle and domain saved with a share: the partner's own link that best matches the bid's vehicles and domains, or "Other" without links.
	function bestLink(id) {
		var own = data.links.filter(function (l) { return l[2] === id; }).sort(function (a, b) { return missing(a) - missing(b); });
		return own[0] || [otherVehicle(), 0, id];
	}
	// How far a [vehicle, domain, partner] link is from the bid: 0 = bid's vehicle and domain, 1 = bid's vehicle only, 2 = neither.
	function missing(l) { return !has(data.bid.vehicles, l[0]) ? 2 : l[1] && !has(data.bid.domains, l[1]) ? 1 : 0; }
	function otherVehicle() {
		var other = data.vehicles.filter(function (v) { return v.name.trim().toLowerCase() === "other"; })[0];
		return other ? other.id : 0;
	}
	// Partners that contain every typed word in their company, contact name or email.
	function searchPartners() {
		var words = search.toLowerCase().split(/\s+/);
		return options.partners.filter(function (o) {
			var text = (o.name + " " + o.contact + " " + o.email).toLowerCase();
			return words.every(function (word) { return text.indexOf(word) !== -1; });
		});
	}
	function listed(key) { return key === "partners" && search ? results : options[key]; }   // what the dropdown shows now
	function drawButton(key) {
		var list = options[key], names = list.filter(function (o) { return has(chosen[key], o.id); }).map(function (o) { return o.name; });
		var text = !list.length ? (data ? "No partners are set up" : "Loading...") : !names.length ? "Select " + key : names.length > 2 ? names.length + " selected" : names.join(", ");
		$("#sp_open_" + key).text(text).attr("title", names.join(", ")).prop("disabled", !list.length);
		if (key === "partners") { drawRecipients(); }
	}
	// "Selected Partners" table above the subject: one row per selected partner (Partner, Contact Person, Email), in the order they were picked.
	function drawRecipients() {
		var $rows = $("#sp_recipients tbody").empty();
		chosen.partners.forEach(function (id) {
			var p = data && data.partners[id];
			if (!p) { return; }
			var contact = $.trim(p.company ? p.contact : (/^Partner #\d+$/.test(p.name) ? "" : p.name));
			var cells = [p.company, contact, p.email];
			var $tr = $("<tr>");
			cells.forEach(function (text, i) { $("<td>").attr("data-label", ["Partner", "Contact Person", "Email"][i]).text(text || "-").appendTo($tr); });
			$rows.append($tr);
		});
		$("#sp_recipients_count").text(chosen.partners.length ? "(" + chosen.partners.length + ")" : "");
		$("#sp_recipients").toggle(chosen.partners.length > 0);
	}
	function drawOptions(key) {
		var $box = filterBox(key).find(".sp-options").empty();
		if (key === "partners") {
			filterBox(key).find(".sp-tools [data-all='1']").toggle(!!search);   // "All" selects only search results, never every partner
			if (search && !results.length) { $box.append($("<div class='sp-none'>").text("No partner found for \"" + search + "\".")); }
		}
		listed(key).forEach(function (o) {
			var $label = $("<label>").append($("<input type='checkbox'>").val(o.id).prop("checked", has(chosen[key], o.id)));   // already-shared partners can be sent the bid again
			var $name = $("<span>").text(o.name).appendTo($label);
			if (o.contact) { $name.append($("<span class='sp-contact'>").text(" (" + o.contact + ")")); }
			if (o.email && key === "partners") { $name.append($("<span class='sp-email'>").text(o.email)); }
			if (o.shared) { $label.attr("title", o.shared).append("<span class='sp-shared-tag'>Shared</span>"); }
			var company = key === "partners" && data.partners[o.id] ? data.partners[o.id].company : "";
			if (company) {   // + icon: add another contact for this company (Add Contact window with the company filled in)
				$label.append($("<button type='button' class='sp-add-contact'>").attr({ "data-id": o.id, title: "Add a contact for " + company, "aria-label": "Add a contact for " + company })
					.html("<img src='images/add-contact.svg' alt=''>"));
			}
			$box.append($label);
		});
		drawButton(key);
	}
	function refreshAfter(key) {
		drawButton(key);
		if (chosen.partners.length) { showError(""); }
	}
	function fill(key, list) {
		options[key] = list;
		chosen[key] = chosen[key].filter(function (id) { return list.some(function (o) { return o.id === id; }); });
		drawOptions(key);
	}
	function closePanels() {
		$("#share_screen .sp-panel").hide();
		$("#share_screen .sp-open").attr("aria-expanded", "false");
		$("#sp_search").val("");
		if (search) { search = ""; results = []; drawOptions("partners"); }
	}

	$("#share_screen")
		.on("click", ".sp-open", function () {
			var open = $(this).attr("aria-expanded") === "true";
			closePanels();
			if (open) { return; }
			var partners = this.id === "sp_open_partners";
			$(this).attr("aria-expanded", "true").next(".sp-panel").show();
			if (partners) { $("#sp_search").trigger("focus"); }
		})
		.on("input", "#sp_search", function () {
			search = this.value.trim();
			results = search ? searchPartners() : [];
			drawOptions("partners");
			filterBox("partners").find(".sp-options").scrollTop(0);
		})
		.on("keydown", "#sp_search", function (e) { if (e.key === "Enter") { e.preventDefault(); } })   // do not send the email
		.on("change", ".sp-options input", function () {
			var key = $(this).closest(".sp-filter").data("key"), id = listed(key)[$(this).closest("label").index()].id;
			chosen[key] = chosen[key].filter(function (x) { return x !== id; });
			if (this.checked) { chosen[key].push(id); }
			refreshAfter(key);
		})
		.on("click", ".sp-tools button", function () {
			var key = $(this).closest(".sp-filter").data("key"), all = $(this).data("all") === 1;
			var ids = listed(key).map(function (o) { return o.id; });
			if (key === "partners" && search) {   // only the partners in the search results; other selections stay
				chosen.partners = chosen.partners.filter(function (id) { return !has(ids, id); }).concat(all ? ids : []);
			} else {
				chosen[key] = all ? ids : [];
			}
			drawOptions(key);
			refreshAfter(key);
		});
	$(document)
		.on("mousedown", function (e) { if (!$(e.target).closest("#share_screen .sp-filter").length) { closePanels(); } })
		.on("keydown", function (e) {
			if (e.key !== "Escape") { return; }
			if ($("#share_screen .sp-panel:visible").length) { e.preventDefault(); }   // close the dropdown only, not the Add Partner window
			closePanels();
		});

	/* ---- Add Contact window ("+ Add Contact", or the + icon on a partner row) ---- */
	var copyFrom = 0, copyCompany = "";   // + icon: the contact clicked and its company
	function showFieldErrors(errors) {
		$("#sp_add_form .sp-field-error").text("");
		$("#sp_add_form input[aria-invalid]").removeAttr("aria-invalid");
		$.each(errors, function (field, text) {
			$("#sp_err_" + field).text(text);
			$("#sp_new_" + field).attr("aria-invalid", "true");
		});
		$("#sp_add_form input[aria-invalid]").first().trigger("focus");
	}
	function setSaving(on) {
		saving = on;
		$("#sp_add_cancel, #sp_add_save").prop("disabled", on);
		$("#sp_add_save").text(on ? "Saving..." : "Save Contact");
	}
	function openAddContact(fromId) {
		closePanels();
		$("#sp_add_form")[0].reset();
		showFieldErrors({});
		copyFrom = fromId || 0;
		copyCompany = copyFrom && data.partners[copyFrom] ? data.partners[copyFrom].company : "";
		$("#sp_new_company_name").val(copyCompany);
		$("#sp_add_title").text(copyCompany ? "Add Contact for " + copyCompany : "Add Contact");
		addDialog.showModal();
		$("#sp_new_first_name").trigger("focus");
	}
	$("#sp_add").on("click", function () { openAddContact(0); });
	$("#share_screen").on("click", ".sp-add-contact", function (e) {
		e.preventDefault();   // do not tick the row's checkbox
		e.stopPropagation();
		openAddContact(Number($(this).attr("data-id")));
	});
	$("#sp_add_cancel").on("click", function () { addDialog.close(); });
	addDialog.addEventListener("cancel", function (e) { if (saving) { e.preventDefault(); } });   // Escape key

	$("#sp_add_form").on("submit", function (e) {
		e.preventDefault();
		if (saving) { return; }
		closePanels();
		var errors = {}, email = $("#sp_new_email").val().trim();
		if (!$("#sp_new_first_name").val().trim()) { errors.first_name = "Please enter the First Name."; }
		if (!$("#sp_new_last_name").val().trim()) { errors.last_name = "Please enter the Last Name."; }
		if (!email) { errors.email = "Please enter the Email ID."; }
		else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { errors.email = "Please enter a valid Email ID, for example name@company.com."; }
		showFieldErrors(errors);
		if (!$.isEmptyObject(errors)) { return; }

		// No vehicles are posted. A contact added with the + icon gets the vehicles and domains of the contact clicked
		// (while the company name is unchanged); otherwise ajax_add_partner.php saves it under "Other".
		var post = $(this).serializeArray();
		if (copyFrom && $("#sp_new_company_name").val().trim() === copyCompany) { post.push({ name: "copy_from", value: copyFrom }); }
		setSaving(true);
		$.ajax({ url: "ajax_add_partner.php", type: "POST", data: post, dataType: "json" })
			.done(function (answer) {
				setSaving(false);
				addDialog.close();
				partnerAdded(answer);
			})
			.fail(function (xhr) {
				setSaving(false);
				showFieldErrors(xhr.responseJSON && xhr.responseJSON.errors || { general: "The contact could not be saved. Please check your connection and try again." });
			});
	});

	// Lists the new partner and selects them. Everything already selected stays selected.
	function partnerAdded(answer) {
		var p = answer.partner;
		data.partners[p.id] = { name: p.name, contact: p.contact, email: p.email, shared: "", company: p.contact ? p.name : "" };
		data.links = data.links.concat(answer.links);
		chosen.partners.push(p.id);
		fill("partners", partnerOptions());
		refreshAfter("partners");
		showDone("Contact " + (p.contact ? p.contact + " (" + p.name + ")" : p.name) + " was added and selected.");
		$("#sp_add").trigger("focus");
	}

	/* ---- Email editor (TinyMCE, loaded the first time the screen is opened) ---- */
	function setContent(html) {
		$("#sp_content").val(html);
		var editor = window.tinymce && tinymce.get("sp_content");
		if (editor) { editor.setContent(html); editor.undoManager.clear(); editor.undoManager.add(); editor.getWin().scrollTo(0, 0); return; }
		if (window.tinymce) { startEditor(); return; }
		if (document.getElementById("sp_tinymce")) { return; }   // still loading: it starts with the textarea's content
		window.tinyMCEPreInit = { base: editorUrl, suffix: ".min", query: "" };
		var s = document.createElement("script");
		s.id = "sp_tinymce";
		s.src = editorUrl + "/tinymce.min.js";
		s.onload = startEditor;
		document.body.appendChild(s);
	}
	function startEditor() {
		if (!$("#share_screen").is(":visible")) { return; }
		var room = window.innerHeight - $("#sp_content").offset().top - 170;   // keeps the Send button on screen when there is space
		tinymce.init({
			selector: "#sp_content",
			theme: "modern",
			height: Math.max(300, room),
			menubar: false,
			branding: false,
			plugins: "lists link paste textcolor table",
			toolbar: "undo redo | bold italic underline | forecolor | alignleft aligncenter alignright | bullist numlist outdent indent | link table | removeformat",
			forced_root_block: "div",
			entity_encoding: "raw",
			convert_urls: false,
			// Same width and text style as the email (the class names win over the editor skin's own font)
			content_style: "body.mce-content-body { max-width: 576px; margin: 0 auto; padding: 4px 16px 20px; font: 14px/1.6 Arial, Helvetica, sans-serif; color: #333; }"
				+ " .mce-content-body td, .mce-content-body th { font-family: Arial, Helvetica, sans-serif; font-size: 14px; }"
		});
	}

	/* ---- Open / close ---- */
	window.displayMessage = function (id) {
		if (window.event && window.event.stopPropagation) { window.event.stopPropagation(); }   // do not also open the bid's details
		var mine = ++request, $screen = $("#share_screen");
		if (!$screen.is(":visible")) {
			listScroll = window.pageYOffset;
			// Everything below this screen is the list. Autocomplete and editor pop-ups are also added to the page end: leave those.
			$hidden = $screen.nextAll().not("script, style, [class^='ui-'], [class*='mce-']").addClass("sp-hidden");
		}
		data = null;
		chosen.partners = [];
		options.partners = [];
		drawOptions("partners");
		closePanels();
		showError("");
		showDone("");
		showResult("", "");
		$("#sp_opp_id").val(id);
		$("#sp_title").text("Loading...");
		$("#sp_subject").val("").prop("disabled", true).removeAttr("aria-invalid");
		$("#sp_include_link").prop("checked", false);
		files = [];
		drawFiles();
		$("#sp_attach_error").text("");
		$("#sp_send").prop("disabled", true).text("Send to Partners");
		$("#sp_add").prop("disabled", true);
		$screen.stop(true, true).fadeIn(150);
		window.scrollTo(0, 0);

		$.getJSON("ajax_vehicle_partners.php", { opp_id: id })
			.done(function (answer) {
				if (mine !== request) { return; }   // cancelled, or another bid was opened meanwhile
				data = answer;
				$("#sp_title").text(data.title);
				$("#sp_subject").val(data.subject).prop("disabled", false);   // editable; goes into this email only
				fill("partners", partnerOptions());
				setContent(data.content);
				$("#sp_send, #sp_add").prop("disabled", false);
			})
			.fail(function (xhr) {
				if (mine !== request) { return; }
				$("#sp_title").empty();
				showError(xhr.status >= 400 && xhr.status < 500 && xhr.responseText ? xhr.responseText : "Could not load the partners and email content. Please try again.");
			});
	};
	$("#sp_close").on("click", function () { $("#sp_cancel").trigger("click"); });   // same as Cancel at the top
	$("#sp_cancel").on("click", function () {
		request++;
		closePanels();
		$("#share_screen").stop(true, true).hide();
		$hidden.removeClass("sp-hidden");
		window.scrollTo(0, listScroll);
	});

	/* ---- Attachments (.pdf / .docx), limits as in includes/shared_opportunities.php ---- */
	var files = [];
	var attachLimit = { file: <?php echo (int) SO_ATTACH_FILE_MAX; ?>, total: <?php echo (int) SO_ATTACH_TOTAL_MAX; ?>, count: <?php echo (int) SO_ATTACH_COUNT_MAX; ?> };
	function fileSize(bytes) { return bytes >= 1048576 ? (bytes / 1048576).toFixed(1) + " MB" : Math.max(1, Math.round(bytes / 1024)) + " KB"; }
	function drawFiles() {
		var $list = $("#sp_file_list").empty();
		files.forEach(function (file, i) {
			var pdf = /\.pdf$/i.test(file.name);
			$list.append($("<li>").append(
				$("<i class='fa'>").addClass(pdf ? "fa-file-pdf-o" : "fa-file-word-o").css("color", pdf ? "#c62828" : "#1e5bb8"),
				$("<span class='sp-file-name'>").text(file.name),
				$("<span class='sp-file-size'>").text(fileSize(file.size)),
				$("<button type='button' class='sp-file-remove'>").attr({ "data-i": i, title: "Remove " + file.name, "aria-label": "Remove " + file.name }).html("&times;")));
		});
	}
	$("#sp_attach_btn").on("click", function () { $("#sp_files").trigger("click"); });
	$("#sp_files").on("change", function () {
		var problems = [], total = files.reduce(function (sum, f) { return sum + f.size; }, 0);
		Array.prototype.forEach.call(this.files, function (file) {
			if (!/\.(pdf|docx)$/i.test(file.name)) { problems.push(file.name + " is not a .pdf or .docx file."); return; }
			if (files.some(function (f) { return f.name === file.name && f.size === file.size; })) { return; }   // already attached
			if (file.size > attachLimit.file) { problems.push(file.name + " is larger than " + fileSize(attachLimit.file) + "."); return; }
			if (files.length >= attachLimit.count) { problems.push("At most " + attachLimit.count + " files can be attached."); return; }
			if (total + file.size > attachLimit.total) { problems.push(file.name + " was not added: all attachments together can be at most " + fileSize(attachLimit.total) + "."); return; }
			files.push(file);
			total += file.size;
		});
		this.value = "";   // the same file can be picked again after removing it
		$("#sp_attach_error").text(problems.join(" "));
		drawFiles();
	});
	$("#sp_file_list").on("click", ".sp-file-remove", function () {
		files.splice(Number($(this).attr("data-i")), 1);
		$("#sp_attach_error").text("");
		drawFiles();
		$("#sp_attach_btn").trigger("focus");
	});

	/* ---- Send ---- */
	$("#sp_form").on("submit", function (e) {
		var editor = window.tinymce && tinymce.get("sp_content");
		if (editor) { editor.save(); }
		var picked = options.partners.filter(function (o) { return has(chosen.partners, o.id); });
		var noSubject = !$.trim($("#sp_subject").val());
		var error = !picked.length ? "Please select at least one partner."
			: noSubject ? "Please enter the email subject."
			: !$("<div>").append($.parseHTML($("#sp_content").val())).text().trim() ? "The email body is empty." : "";
		e.preventDefault();   // sent in the background; the result is shown under the button
		showError(error);
		showResult("", "");
		$("#sp_subject").attr("aria-invalid", noSubject && picked.length ? "true" : null);
		if (error) { window.scrollTo(0, 0); return; }
		$("#sp_selected").empty().append(picked.map(function (o) { return $("<input type='hidden' name='managers[]'>").val(o.value); }));
		$("#sp_send").prop("disabled", true).text("Please Wait...");
		var mine = request, oppId = Number($("#sp_opp_id").val());
		// Sent as a file upload (FormData) so the attachments go along; ajax=1 is also in the URL (see forward_managers.php).
		var form = new FormData(this);
		form.append("ajax", "1");
		files.forEach(function (file) { form.append("attachments[]", file, file.name); });
		$.ajax({ url: this.action + "?ajax=1", type: "POST", data: form, processData: false, contentType: false, dataType: "json" })
			.done(function (answer) {
				if (mine !== request) { return; }   // the screen was closed or another bid opened meanwhile
				var $msg = $("<div>").append($("<h4>").text(answer.heading));
				(answer.lines || []).forEach(function (line) { $msg.append($("<p>").html(line)); });   // lines are escaped by forward_managers.php
				showResult(answer.type, $msg.contents());
				markShared(oppId, answer.sent || []);
				if (answer.type === "ok") { files = []; drawFiles(); }   // sent: start the next email without attachments
			})
			.fail(function () {
				if (mine !== request) { return; }
				showResult("error", $("<p>").text("The email could not be sent. Please check your connection and try again."));
			})
			.always(function () { if (mine === request) { $("#sp_send").prop("disabled", false).text("Send to Partners"); } });
	});
	function showResult(type, $content) {
		var $box = $("#sp_result").removeClass("sp-result-ok sp-result-warn sp-result-error").empty();
		if (type) { $box.addClass("sp-result-" + type).append($content); }
	}
	// Partners just emailed are shown as Shared (and unticked), and the bid's Share icon turns into the "Shared" one (green tick).
	function markShared(oppId, ids) {
		if (!ids.length) { return; }
		var now = new Date(), note = "Shared on " + now.toLocaleDateString("en-US", { month: "2-digit", day: "2-digit", year: "numeric" })
			+ " " + now.toLocaleTimeString("en-US", { hour: "2-digit", minute: "2-digit" }) + " by you";
		ids.forEach(function (id) { if (data.partners[id] && !data.partners[id].shared) { data.partners[id].shared = note; } });   // same note as after a reload
		chosen.partners = chosen.partners.filter(function (id) { return !has(ids, id); });
		fill("partners", partnerOptions());
		var tip = "Shared - you have already shared this bid. Click to share it with more partners.";
		$(".sp-detail-share").filter(function () { return $(this).attr("onclick") === "displayMessage(" + oppId + ")"; })
			.addClass("sp-shared-by-me").attr({ title: tip, "aria-label": tip })
			.find("img").attr("src", function (i, src) { return src.replace("share-partner.svg", "shared-partner.svg"); });
	}
})();
</script>
