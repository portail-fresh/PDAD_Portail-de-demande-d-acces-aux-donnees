"use client";

import { useEffect } from "react";
import { message, notification } from "antd";

export default function MessageConfigProvider() {
  useEffect(() => {
    message.config({
      duration: 5, // Durée des messages (secondes)
      maxCount: 5,
      top: 80,
    });

    notification.config({
      duration: 6,
      placement: 'topRight',
    });
  }, []);

  return null; // Ne rend rien, juste un setup
}
