<div id="$HolderID" class="mb-4">
    <label class="fdk-choice flex items-center gap-2 cursor-pointer w-fit" for="$ID">
        $Field
        <span>$Title</span>
        <% if $RightTitle %><span class="text-xs opacity-60">$RightTitle</span><% end_if %>
    </label>
    <% if $Message %>
    <div class="text-xs text-error mt-1">$Message</div>
    <% end_if %>
    <% if $Description %>
    <p class="text-xs text-base-content/60 mt-1">$Description</p>
    <% end_if %>
</div>
