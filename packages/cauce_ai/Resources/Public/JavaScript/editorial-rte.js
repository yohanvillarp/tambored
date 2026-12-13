import { Plugin } from '@ckeditor/ckeditor5-core';

const editors = new WeakMap();

export function richTextField(textarea) {
  const editor = editors.get(textarea);
  if (!editor || editor.isReadOnly || editor.plugins.has('SourceEditing')
    && editor.plugins.get('SourceEditing').isSourceEditingMode) return null;

  const selection = editor.model.document.selection;
  const range = selection.rangeCount === 1 ? selection.getFirstRange() : null;
  const items = range && !range.isCollapsed ? Array.from(range.getItems()) : [];
  const replace = items.length === 1 && items[0].is('$textProxy');
  const original = editor.getData();
  const template = document.createElement('template');
  template.innerHTML = original;
  template.content.querySelectorAll('p, li, h1, h2, h3, h4, blockquote, br').forEach((block) => {
    block.after(document.createTextNode('\n'));
  });
  const text = items.length > 0 ? items.map((item) => item.is('$textProxy') ? item.data : '\n').join('')
    : template.content.textContent.trim();

  return {
    text,
    action: replace ? 'Reemplazar la selección' : 'Añadir al final del contenido',
    unchanged: () => editor.getData() === original && !editor.isReadOnly,
    apply: (proposal) => {
      if (replace && !proposal.includes('\n')) {
        editor.model.change((writer) => {
          const target = writer.createSelection(range);
          editor.model.insertContent(writer.createText(proposal, items[0].getAttributes()), target);
        });
        return;
      }
      if (replace) throw new Error('selection_requires_one_line');
      const content = document.createElement('div');
      proposal.split(/\n+/).forEach((line) => {
        const p = document.createElement('p');
        p.textContent = line;
        content.append(p);
      });
      const fragment = editor.data.toModel(editor.data.processor.toView(content.innerHTML));
      editor.model.change((writer) => {
        editor.model.insertContent(fragment, writer.createPositionAt(editor.model.document.getRoot(), 'end'));
      });
    },
  };
}

export default class EditorialRichTextPlugin extends Plugin {
  init() {
    if (this.editor.sourceElement instanceof HTMLTextAreaElement) {
      editors.set(this.editor.sourceElement, this.editor);
    }
  }

  destroy() {
    if (this.editor.sourceElement) editors.delete(this.editor.sourceElement);
    super.destroy();
  }
}
