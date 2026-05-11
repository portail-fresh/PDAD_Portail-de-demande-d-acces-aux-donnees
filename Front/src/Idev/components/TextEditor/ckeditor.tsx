'use client';

import React, { useEffect, useState } from 'react';
import { CKEditor } from '@ckeditor/ckeditor5-react';
import ClassicEditor from '@ckeditor/ckeditor5-build-classic';
import { MAX_LENGHT_CKEDITOR } from '@/Idev/constants/AppConst';
import Image from 'next/image';
declare global {
  interface Window {
    __CKEDITORS__?: any;
  }
}

export { };
interface Props {
  value: string;
  onChange: (data: string) => void;
  showToolbar: boolean;
  hideToolbarToggleButton?: boolean;
  disabled?: boolean;
  maxLength?: number;
  onReady?: (editor: any) => void;
  reference?: string;
}
const CkeditorComponent: React.FC<Props> = ({ value, onChange, showToolbar, hideToolbarToggleButton = false, disabled, maxLength = MAX_LENGHT_CKEDITOR, onReady, reference }) => {

  const [toolbar, setToolbar] = useState(showToolbar)
  const [localData, setLocalData] = useState(value);
  const [plainTextLength, setPlainTextLength] = useState(0);

  useEffect(() => {
    setLocalData(value);
    const stripped = value
      ?.replace(/&nbsp;/g, ' ')   // Convertir les espaces CKEditor
      .replace(/<[^>]*>/g, '')    // Retirer les tags HTML
      || ''; setPlainTextLength(stripped.length);
  }, [value]);

  const toggleToolbar = () => {
    setToolbar(prev => {
      const newValue = !prev;
      return newValue;
    });
  };

  const config = {
    toolbar: toolbar
      ? [
        'undo', 'redo',
        '|',
        'heading',
        '|',
        'bold', 'italic', 'link',
        '|',
        'bulletedList', 'numberedList',
        '|',
        'outdent', 'indent',
        '|',
        'blockQuote', 'insertTable',
        '|',
        'alignment',
        '|',
        'removeFormat'
      ]
      : [], // hidden
    image: {
      toolbar: ['imageTextAlternative', 'imageStyle:full', 'imageStyle:side'],
    },
    ckfinder: {
      uploadUrl: '',
    },
  };

  const handleChange = (_: any, editor: any) => {
    const data = editor.getData();

    const plainText = data
      .replace(/&nbsp;/g, ' ')
      .replace(/<[^>]*>/g, '');

    if (plainText.length <= maxLength) {
      setLocalData(data);
      setPlainTextLength(plainText.length);
      onChange(data);
    } else {
      if (data !== localData) {
        editor.setData(localData);
      }
    }
  };

  return (

    <div className='position-relative'>

      <CKEditor
        key={toolbar ? 'toolbar' : 'no-toolbar'}
        editor={ClassicEditor as any}
        config={config}
        data={localData}
        onReady={(editor: any) => {
          if (onReady) onReady(editor);
          window.__CKEDITORS__ = window.__CKEDITORS__ || {};
          const key = reference ?? editor.id ?? Math.random();
          window.__CKEDITORS__[key] = editor;
        }}
        onChange={handleChange}
        disabled={disabled}
      />

      {/* Compteur de caractères */}
      <div className='custom-text-meta'>
        {plainTextLength}/{maxLength}
      </div>

      {/* Toggle toolbar image (only if allowed) */}
      {!hideToolbarToggleButton && (
        <Image
          src="/assets/images/draw-text.svg"
          alt="Toggle Toolbar"
          onClick={toggleToolbar}
          className='ckeditor-togglr-btn'
          width={100}
          height={100}
          onMouseEnter={(e) => {
            (e.currentTarget.style.backgroundColor = '#e6f4ff');
            e.currentTarget.style.transform = 'scale(1.1)';
            e.currentTarget.style.boxShadow = '0 0 10px #1890ff';
          }}
          onMouseLeave={(e) => {
            e.currentTarget.style.transform = 'scale(1)';
            e.currentTarget.style.boxShadow = '0 0 6px rgba(0,0,0,0.2)';
          }}
        />

      )}
    </div>
  );
};

export default CkeditorComponent;