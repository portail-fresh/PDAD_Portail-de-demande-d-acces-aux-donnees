"use client";

import { useAuth } from "@/contexts/AuthContext";
import { useGlobalVars } from "@/contexts/GlobalContext";
import { addFieldComment, resolveFieldComments } from "@/services/application";
import {
  CheckCircleFilled,
  CloseOutlined,
  CommentOutlined,
  MessageOutlined,
  SendOutlined
} from "@ant-design/icons";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Badge, Button, Input, Tooltip, Typography } from "antd";
import { useEffect, useRef, useState } from "react";
import { useIntl } from "react-intl";

const { Paragraph } = Typography;

const ResolvedCommentIcon = () => (
  <div className="position-relative d-inline-block resolved-comment-wrapper">
    <CommentOutlined className="resolved-comment-icon" />
    <CheckCircleFilled className="resolved-comment-check" />
  </div>
);



export interface AppComment {
  id?: number;
  content?: string;
  createdAt?: string;
  createdBy?: {
    id: number;
    name: string;
  };
  status?: "pending" | "sent" | "resolved";
  isResolved?: boolean;
}
interface CommentBoxProps {
  fieldId: string;
  openField: string | null;
  setOpenField: (fieldId: string | null) => void;
  applicationId: number;
  applicationStatus: string
  initialComments: AppComment[];
  onCommentAdded?: (newComment: AppComment) => void;
  can_resolve?: string;
}

const Commentbox: React.FC<CommentBoxProps> = ({
  fieldId,
  openField,
  setOpenField,
  applicationId,
  applicationStatus,
  initialComments,
  onCommentAdded,
  can_resolve
}) => {
  const { currentStep } = useGlobalVars();
  const [comments, setComments] = useState<AppComment[]>([]);
  const [newComment, setNewComment] = useState("");
  const [unresolvedComments, setUnresolvedComments] = useState(0);
  const [isFullscreen, setIsFullscreen] = useState(true);
  const commentBoxRef = useRef<HTMLDivElement>(null);
  const commentListRef = useRef<HTMLDivElement>(null);
  const queryClient = useQueryClient();


  const isVisible = openField === fieldId;
  const {user} = useAuth();


  const { mutate: resolveComments } = useMutation({
    mutationFn: ({ applicationId, reference }: { applicationId: number; reference: string }) =>
      resolveFieldComments({ applicationId, reference }),
    onSuccess: () => {
      setComments((prev) => prev.map((c) => ({ ...c, isResolved: true })));
      queryClient.invalidateQueries({
        predicate: (query) =>
          query.queryKey[0] === "application-details"
      });
      setUnresolvedComments(0);
    },
    onError: (error) => {
      console.error(error);
    },
  });

  useEffect(() => {
    if (initialComments) {
      setComments(initialComments);
    }
  }, [fieldId, initialComments]);

  useEffect(() => {
    if (commentListRef.current) {
      commentListRef.current.scrollTop = commentListRef.current.scrollHeight;
    }
  }, [comments]);

  const { mutate: submitComment } = useMutation({
    mutationFn: addFieldComment,
    onSuccess: () => {
      setNewComment("");
      const optimisticComment: AppComment = {
        content: newComment,
        createdAt: new Date().toISOString(),
        createdBy: {
          id: typeof user?.id === "string" ? parseInt(user.id, 10) : (user?.id || 0),
          name: `${user?.firstname || ""} ${user?.lastname || ""}`,
        },
        status: "pending",
        isResolved: false,
      };
      if (onCommentAdded) {
        onCommentAdded(optimisticComment);
      }
    },
    onError: (error) => {
      console.error(error);
    },
  });

  const handleAddComment = () => {
    if (!newComment.trim()) return;
    const formData = new FormData();
    formData.append("applicationId", applicationId.toString());
    formData.append("reference", fieldId);
    formData.append("fieldType", "string");
    formData.append("fieldValue", newComment);
    submitComment(formData);
  };
  const intl = useIntl();
  useEffect(() => {
    setUnresolvedComments(comments.filter((c) => !c.isResolved).length);
  }, [comments]);

  const handleResolveComments = () => {
    resolveComments({ applicationId, reference: fieldId });
  };

  useEffect(() => {
    if (isVisible && commentBoxRef.current) {
      const textContainer = commentBoxRef.current.querySelector(".Commentbox-text");
      if (textContainer) {
        setTimeout(() => {
          textContainer.scrollTop = textContainer.scrollHeight;
        }, 100);
      }
    }
  }, [isVisible, comments]);

  useEffect(() => {
    const handleClickOutside = (e: MouseEvent) => {
      if (commentBoxRef.current && !commentBoxRef.current.contains(e.target as Node)) {
        setOpenField(null);
      }
    };
    if (isVisible) {
      document.addEventListener("mousedown", handleClickOutside);
    }
    return () => {
      document.removeEventListener("mousedown", handleClickOutside);
    };
  }, [isVisible]);

  const commentPanel = (
    <div ref={commentBoxRef} className={`Commentbox-card ${isFullscreen ? "fullscreen" : ""}`}>
      <div className="commentbox-actions">
        <div className="fullscreen-buttons">
          <Button type="text" icon={<CloseOutlined />} onClick={() => {

            if (applicationId) {
              queryClient.invalidateQueries({
                predicate: (query) =>
                  query.queryKey[0] === "application-details"
              });
            }

            setTimeout(() => {
              setOpenField(null);
            }, 200);
          }} />
        </div>
      </div>

      <div className="Commentbox-body">
        <div className="Commentbox-text" ref={commentListRef}>
          {comments.length === 0 ? (
            <Paragraph italic className="aucun-commentaire-word">
              {intl.formatMessage({ id: "ApplicationList.projectMessaging.noComment" })}
            </Paragraph>) : comments.map((c) => (
              <div
                key={c.id}
                className={`comment-card ${c.isResolved ? "resolved-comment" : ""}`}
              >
                <div className="comment-author">{c.createdBy?.name || "Auteur inconnu"}</div>
                <div className="comment-content">{c.content}</div>
                <div className="comment-date">
                  {new Date(c.createdAt ?? Date.now()).toLocaleString("fr-FR")}
                </div>
              </div>
            ))

          }
        </div>
        {<div className="Box-input-container">
          <Input.TextArea
            placeholder={intl.formatMessage({ id: "ApplicationList.projectMessaging.placeholder.comment" })}
            autoSize={{ minRows: 2 }}
            value={newComment}
            onChange={(e) => setNewComment(e.target.value)}
            onKeyDown={(e) => {
              if (e.key === "Enter" && !e.shiftKey) {
                e.preventDefault();
                handleAddComment();
              }
            }}
            className="Commentbox-input"
          />

          <div className="d-flex flex-column align-items-center me-2 mb-2">
            <Typography.Text className="text-muted-12">
              {intl.formatMessage({ id: "ApplicationList.projectMessaging.send" })}
            </Typography.Text>
            <Tooltip title={intl.formatMessage({ id: "ApplicationList.projectMessaging.send" })}>
              <Button
                type="primary"
                shape="circle"
                icon={<SendOutlined className="ms-2px" />}
                onClick={handleAddComment}
                className="Commentbox-input-button"
              />
            </Tooltip>
          </div>

          {(unresolvedComments > 0 && can_resolve) && (
            <Tooltip title={intl.formatMessage({ id: "ApplicationList.projectMessaging.resolve" })}>
              <div className="d-flex flex-column align-items-center me-2 mb-2">
                <Typography.Text className="text-muted-12">
                  {intl.formatMessage({ id: "ApplicationList.projectMessaging.resolve" })}
                </Typography.Text>
                <Button
                  type="text"
                  icon={<ResolvedCommentIcon />}
                  onClick={handleResolveComments}
                  className="resolve-comment-button-inside"
                />
              </div>
            </Tooltip>
          )}
        </div>}
      </div>
    </div>
  );

  return currentStep === 2 && applicationStatus === "instruction" ? (
    <div className="commentbox-wrapper">
      <Badge count={unresolvedComments > 0 ? unresolvedComments : 0} offset={[-4, 4]}>
        <Button
          shape="circle"
          icon={<MessageOutlined />}
          onClick={() => setOpenField(isVisible ? null : fieldId)}
          className={`Commentbox-button
            ${unresolvedComments > 0 ? "unresolved" : ""}
            ${comments.some(c => !c.isResolved && c.status === "pending") ? "pending-unresolved" : ""}
          `}
        />
      </Badge>
      {isVisible && commentPanel}
    </div>
  ) : null;
};

export default Commentbox;