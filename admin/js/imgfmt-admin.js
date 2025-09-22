(function ($) {
  $(document).ready(function () {
    // Debug: Log script loading
    console.log(
      "Image Format Converter JS loaded. jQuery version: " + $.fn.jquery
    );

    // Verify elements
    if ($("#imgfmt-settings-toggle").length) {
      console.log("Settings toggle button found");
    } else {
      console.error("Settings toggle button not found");
    }
    if ($("#imgfmt-instructions-toggle").length) {
      console.log("Instructions toggle button found");
    } else {
      console.error("Instructions toggle button not found");
    }

    var mediaUploader;

    // Media uploader
    $("#imgfmt-upload-button").on("click", function (e) {
      e.preventDefault();
      console.log("Select Image button clicked");
      try {
        if (mediaUploader) {
          mediaUploader.open();
          return;
        }
        mediaUploader = wp
          .media({
            title: "Select Image",
            button: { text: "Use this image" },
            multiple: false,
          })
          .on("select", function () {
            var attachment = mediaUploader
              .state()
              .get("selection")
              .first()
              .toJSON();
            $("#imgfmt-image-url").val(attachment.url);
            console.log("Image selected: " + attachment.url);
          })
          .open();
      } catch (err) {
        console.error("Error opening media uploader: " + err.message);
      }
    });

    // Toggle settings section with animation
    $("#imgfmt-settings-toggle").on("click", function (e) {
      e.preventDefault();
      console.log("Settings toggle clicked");
      try {
        $("#imgfmt-settings").slideToggle(300, function () {
          $(this).toggleClass("active");
          console.log(
            "Settings section toggled. Display: " + $(this).css("display")
          );
        });
        var label =
          $(this).text() === imgfmtAjax.settings_label
            ? imgfmtAjax.hide_settings_label
            : imgfmtAjax.settings_label;
        $(this).text(label);
      } catch (err) {
        console.error("Error toggling settings: " + err.message);
      }
    });

    // Toggle instructions section with animation
    $("#imgfmt-instructions-toggle").on("click", function (e) {
      e.preventDefault();
      console.log("Instructions toggle clicked");
      try {
        $("#imgfmt-instructions").slideToggle(300, function () {
          $(this).toggleClass("active");
          console.log(
            "Instructions section toggled. Display: " + $(this).css("display")
          );
        });
        var label =
          $(this).text() === imgfmtAjax.instructions_label
            ? imgfmtAjax.hide_instructions_label
            : imgfmtAjax.instructions_label;
        $(this).text(label);
      } catch (err) {
        console.error("Error toggling instructions: " + err.message);
      }
    });
  });
})(jQuery.noConflict());
