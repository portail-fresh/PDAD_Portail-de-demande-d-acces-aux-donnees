// 'use client';
import { Tooltip } from 'antd';
import { TooltipPlacement } from 'antd/lib/tooltip';

export const getStringFromHtml = (htmlContent: string) => {
  return htmlContent.replace(/(<([^>]+)>)/gi, '');
};

export const generateUniqueID = () => {
  return `v1-${Date.now()}-${Math.floor(Math.random() * (9e12 - 1)) + 1e12}`;
};

export const ellipsisLines = (
  content: string,
  placement: TooltipPlacement = 'top',
) => {
  if (content) {
    return (
      <Tooltip placement={placement} title={content}>
        <div
          className="d-block w-100 text-truncate mw-250"
        >
          {content}
          {content.length > 40 && '...'}
        </div>
      </Tooltip>
    );
  } else {
    return handleNullValue(content);
  }
};

export const handleNullValue = (value: string | null) => {
  if (value === null) {
    return '-';
  } else {
    return value;
  }
};

export const formatCurrency = (
  value: number,
  currencyFormat: {
    language: string;
    currency: string;
  },
  decimalDigits: number,
) => {
  return new Intl.NumberFormat(currencyFormat?.language || 'en-IN', {
    style: 'currency',
    currency: currencyFormat?.currency || 'INR',
    minimumFractionDigits: decimalDigits,
    maximumFractionDigits: decimalDigits,
  }).format(value);
};

export const priceFixed = (total :any ) => {
  total=parseFloat(total)
  return total.toFixed(2);
}

export const formatEmail = (email : any) => {
  const emailParts = email?.split('@');
  if (emailParts?.length !== 2) {
    return email;
  }
  const namePart = emailParts[0];
  const domainPart = emailParts[1];
  const visiblePart = namePart.slice(0, 3); // Get the first three letters
  const hiddenPart = '*'.repeat(namePart.length - 3); // Hide the rest with asterisks
  return `${visiblePart}${hiddenPart}@${domainPart}`;
};
export const formatMobileNumber = (mobileNumber : any) => {
  if (mobileNumber?.length < 3) {
    return mobileNumber; 
  }
  const visiblePart = mobileNumber?.slice(0, 3); 
  const hiddenPart = '*'.repeat(mobileNumber?.length - 3); 
  return `${visiblePart}${hiddenPart}`;
};
export const generateRandomCode = () => {
  const letters = "ABCDEFGHIJQLMNOPKRSTUVWXYZabcdefghijqlmnopkrstuvwxyz";
  const code = Array.from(
    { length: 2 },
    () => letters[Math.floor(Math.random() * letters.length)]
  ).join("") +
    Math.floor(1000 + Math.random() * 9000).toString() +
    Array.from(
      { length: 2 },
      () => letters[Math.floor(Math.random() * letters.length)]
    ).join("") +
    Math.floor(1000 + Math.random() * 9000).toString()
  return code
} 