(function($) {
  let inputGroup = '<div class="input-group file-upload"></div>';
  let fileNameDisplay = '<div tabindex="-1" ' +
        'class="form-control file-caption kv-fileinput-caption" ' +
        'title="">' +
      '<span class="kv-caption-icon" style="display: none;">' +
        '<svg class="loris-icon" aria-hidden="true" focusable="false">' +
        '<use href="' + loris.BaseURL + '/images/icons.svg#file"></use>' +
        '</svg></span>' +
      '<div class="file-caption-name"></div>' +
    '</div>';
  let inputButtonGroup = '<div class="input-group-btn"></div>';
  let inputButton = '<div class="btn btn-primary btn-file"></div>';
  let wrapper = function(element) {
    const browseLabel = $(element).data('browseLabel');

    const buttonText =
    '<svg class="loris-icon" aria-hidden="true" focusable="false">' +
      '<use href="' + loris.BaseURL + '/images/icons.svg#folderOpen"></use>' +
      '</svg>'
    + '&nbsp;' + browseLabel;
    $(element).wrap(inputGroup);
    $(element).before(fileNameDisplay);
    $(element).parent().find('.file-caption-name').attr('id', element.name);
    $(element).wrap(inputButtonGroup);
    $(element).wrap(inputButton);
    $(element).before(buttonText);
  };

  $.fn.FileUpload = function() {
    this.each(function(index, element) {
      wrapper(element);
      $(element).change(function() {
        let filename = $(this).val().split('\\').pop();
        let placeHolder = $(this)
          .parent().parent().parent()
          .find('.file-caption-name');
        $(placeHolder).html(filename);
      });
    });
    return this;
  };
})(jQuery);
