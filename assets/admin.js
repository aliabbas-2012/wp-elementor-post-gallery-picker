(function ($) {
  "use strict";

  var frame = null;
  var FALLBACK_TEXT = {
    untitled: "Untitled image",
  };

  function safeText(value) {
    if (typeof value !== "string") {
      return "";
    }
    return $.trim(value);
  }

  function parseHtmlMap() {
    var raw = $("#pgp_gallery_image_html").val() || "";
    if (!raw) {
      return {};
    }
    try {
      var parsed = JSON.parse(raw);
      return parsed && typeof parsed === "object" ? parsed : {};
    } catch (e) {
      return {};
    }
  }

  function saveHtmlMap(map) {
    $("#pgp_gallery_image_html").val(JSON.stringify(map));
  }

  function normalizeHtmlMapForIds(ids) {
    var current = parseHtmlMap();
    var next = {};
    ids.forEach(function (id) {
      var key = String(id);
      if (typeof current[key] === "string" && $.trim(current[key]) !== "") {
        next[key] = current[key];
      }
    });
    saveHtmlMap(next);
    return next;
  }

  function renderPreview(selection) {
    var $preview = $("#pgp-gallery-preview");
    $preview.empty();
    var $list = $('<ul class="pgp-admin-gallery-list"></ul>');
    var selectedIds = [];
    selection.each(function (attachment) {
      selectedIds.push(attachment.get("id"));
    });
    var htmlMap = normalizeHtmlMapForIds(selectedIds);

    selection.each(function (attachment) {
      var data = attachment.toJSON();
      var imageId = attachment.get("id");
      var thumb = data.sizes && data.sizes.thumbnail ? data.sizes.thumbnail.url : data.url;
      var title = safeText(data.title) || FALLBACK_TEXT.untitled;
      var caption = safeText(data.caption);
      var description = safeText(data.description);
      var customHtml = typeof htmlMap[String(imageId)] === "string" ? htmlMap[String(imageId)] : "";
      var shortDescription =
        description.length > 140 ? description.slice(0, 140) + "..." : description;

      var $item = $('<li class="pgp-admin-gallery-item"></li>');
      if (thumb) {
        $item.append(
          $("<img>", {
            src: thumb,
            alt: "",
            class: "pgp-admin-gallery-thumb",
          })
        );
      }

      var $meta = $('<div class="pgp-admin-gallery-meta"></div>');
      $meta.append($('<div class="pgp-admin-gallery-title"></div>').text(title));
      if (caption) {
        $meta.append($('<div class="pgp-admin-gallery-caption"></div>').text(caption));
      }
      if (shortDescription) {
        $meta.append($('<div class="pgp-admin-gallery-description"></div>').text(shortDescription));
      }
      $meta.append($('<label class="pgp-admin-gallery-html-label">Custom Caption HTML</label>'));
      $meta.append(
        $('<textarea class="pgp-admin-gallery-html" rows="3" placeholder="<strong>Custom caption HTML</strong>"></textarea>')
          .attr("data-image-id", imageId)
          .val(customHtml)
      );

      $item.append($meta);
      $list.append($item);
    });

    $preview.append($list);
  }

  $(document).on("click", "#pgp-open-gallery-media", function (e) {
    e.preventDefault();

    if (frame) {
      frame.open();
      return;
    }

    frame = wp.media({
      title: "Select Gallery Images",
      button: {
        text: "Use these images",
      },
      multiple: true,
      library: {
        type: "image",
      },
    });

    frame.on("open", function () {
      var idsVal = $("#pgp_gallery_image_ids").val() || "";
      var ids = idsVal
        .split(",")
        .map(function (v) {
          return parseInt($.trim(v), 10);
        })
        .filter(function (v) {
          return !isNaN(v) && v > 0;
        });

      var selection = frame.state().get("selection");
      selection.reset();

      ids.forEach(function (id) {
        var attachment = wp.media.attachment(id);
        attachment.fetch();
        selection.add(attachment);
      });
    });

    frame.on("select", function () {
      var selection = frame.state().get("selection");
      var ids = [];

      selection.each(function (attachment) {
        ids.push(attachment.get("id"));
      });

      $("#pgp_gallery_image_ids").val(ids.join(","));
      renderPreview(selection);
    });

    frame.open();
  });

  $(document).on("click", "#pgp-clear-gallery-media", function (e) {
    e.preventDefault();
    $("#pgp_gallery_image_ids").val("");
    $("#pgp_gallery_image_html").val("{}");
    $("#pgp-gallery-preview").empty();
  });

  $(document).on("input", ".pgp-admin-gallery-html", function () {
    var imageId = $(this).data("image-id");
    if (!imageId) {
      return;
    }
    var map = parseHtmlMap();
    var key = String(imageId);
    var value = $(this).val();
    if (typeof value === "string" && $.trim(value) !== "") {
      map[key] = value;
    } else {
      delete map[key];
    }
    saveHtmlMap(map);
  });
})(jQuery);

