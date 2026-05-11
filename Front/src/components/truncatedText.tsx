import React, { useRef, useEffect, useState } from 'react';
import { Tooltip, Typography } from 'antd';


interface MultiLineProps {
  text: React.ReactNode;
  lines?: number;
  className?: string;
  style?: React.CSSProperties;
  tooltipTitle?: string;
}

export const MultiLineTruncateWithTooltip: React.FC<MultiLineProps> = ({
  text,
  lines = 2,
  className = "",
  style = {},
  tooltipTitle,
}) => {
  const ref = useRef<HTMLDivElement>(null);
  const [isTruncated, setIsTruncated] = useState(false);
  const [tooltipContent, setTooltipContent] = useState<string | undefined>(undefined);

  useEffect(() => {
    const el = ref.current;
    if (el) {
      setIsTruncated(el.scrollHeight > el.clientHeight);

      if (!tooltipTitle) {
        const textContent = el.textContent?.trim();
        if (textContent) {
          const words = textContent.split(/\s+/);
          setTooltipContent(words.length > 100 ? words.slice(0, 100).join(" ") + " ..." : textContent);
        }
      }
    }
  }, [text, lines, tooltipTitle]);

  const content = (
    <div
      ref={ref}
      className={`multi-line-truncate ${className}`}
      style={{
        WebkitLineClamp: lines,
        display: "-webkit-box",
        WebkitBoxOrient: "vertical",
        overflow: "hidden",
        ...style,
      }}
    >
      {typeof text === "string" ? (
        <p dangerouslySetInnerHTML={{ __html: text }} />
      ) : (
        text
      )}
    </div>
  );

  return isTruncated ? (
    <Tooltip title={tooltipTitle ?? tooltipContent}>
      <div>{content}</div>
    </Tooltip>
  ) : (
    content
  );
};

export const TruncatedTitle: React.FC<{ text: string }> = ({ text }) => {
  const titleRef = useRef<HTMLDivElement>(null);
  const [isTruncated, setIsTruncated] = useState(false);

  useEffect(() => {
    const el = titleRef.current;
    if (el) {
      setIsTruncated(el.scrollWidth > el.clientWidth);
    }
  }, [text]);

  const title = (
    <span
      className="title fs-16 fs-md-18 mb-0 text-truncate"
      ref={titleRef}
    >
      {text}
    </span>
  );

  return isTruncated ? (
    <Tooltip title={text}>
      <div className='w_100'>{title}</div>
    </Tooltip>
  ) : (
    title
  );
};