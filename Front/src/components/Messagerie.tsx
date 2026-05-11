import { getFormattedDate } from "@/Idev/helpers/DateHelper";
import {
  DeleteOutlined,
  PaperClipOutlined,
  PictureOutlined,
  UserOutlined,
} from "@ant-design/icons";
import { useAuth } from "@/contexts/AuthContext";
import {
  Avatar,
  Button,
  Input,
  Layout,
  List,
  Typography,
  Upload,
  message
} from "antd";
import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import {
  getMessagesByApplicationId,
  sendMessageApi,
} from "@/services/application";
import { useIntl } from "react-intl";
import { downloadmessageDocument } from "@/services/download";

const { Content } = Layout;
const { Text } = Typography;

const Messagerie: React.FC<MessagerieProps> = ({
  applicationId,
  profileId,
}) => {
  const { user } = useAuth();
  const [inputMessage, setInputMessage] = useState("");
  const [pendingFiles, setPendingFiles] = useState<File[]>([]);
  const [pendingImages, setPendingImages] = useState<File[]>([]);
  const sendMessage = () => {
    if (
      !user?.id ||
      !applicationId ||
      (!inputMessage.trim() &&
        pendingFiles.length === 0 &&
        pendingImages.length === 0)
    ) {
      return;
    }

    const formData = new FormData();
    formData.append("sender_id", user.id.toString());
    formData.append("content", inputMessage.trim() || "");

    let docIndex = 1;
    pendingFiles.forEach((file) => {
      formData.append(`document_${docIndex}`, file);
      docIndex++;
    });

    pendingImages.forEach((image) => {
      formData.append(`document_${docIndex}`, image);
      docIndex++;
    });

    sendMessageMutation({ applicationId, formData, profileId: profileId });
  };
  const intl = useIntl();
  const queryClient = useQueryClient();

  const { mutate: sendMessageMutation , isPending } = useMutation({
    mutationFn: sendMessageApi,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["messages", applicationId] });
      setInputMessage("");
      setPendingFiles([]);
      setPendingImages([]);
    },
    onError: (err: any) => {
      message.error(err?.response?.data?.message);
    },
  });
  const handleRemovePendingFile = (index: number) => {
    setPendingFiles((prev) => prev.filter((_, i) => i !== index));
  };

  const handleRemovePendingImage = (index: number) => {
    setPendingImages((prev) => prev.filter((_, i) => i !== index));
  };

  const {
    data: fetchedMessages,
    isLoading,
  } = useQuery({
    queryKey: ["messages", applicationId, profileId],
    queryFn: () => getMessagesByApplicationId(applicationId, profileId),
    enabled: !!applicationId,
  });
  return (
    <>
      <Layout className="Messagerie-layout">
        <Typography.Title level={3} className="Messagerie-title">
          {intl.formatMessage({ id: "ApplicationList.projectMessaging.title" })}
        </Typography.Title>

        <Content className="Messagerie-content">

          <div className="TicketEditor-wrapper">
            {(pendingFiles.length > 0 || pendingImages.length > 0) && (
              <div className="PendingUploadPreview">
                {pendingFiles.map((file, idx) => (
                  <div
                    key={`file-${idx}`}
                    className="d-flex align-items-center align-content-between py-1 px-2"
                  >
                    <Text type="secondary" className="me-2">
                      {" "}
                      {file.name}
                    </Text>
                    <Button
                      icon={<DeleteOutlined />}
                      size="small"
                      type="text"
                      danger
                      onClick={() => handleRemovePendingFile(idx)}
                    />
                  </div>
                ))}

                {pendingImages.map((image, idx) => (
                  <div
                    key={`img-${idx}`}
                    className="d-flex align-items-center align-content-between py-1 px-2"
                  >
                    <Text type="secondary" className="me-2">
                      {" "}
                      {image.name}
                    </Text>
                    <Button
                      icon={<DeleteOutlined />}
                      size="small"
                      type="text"
                      danger
                      onClick={() => handleRemovePendingImage(idx)}
                    />
                  </div>
                ))}
              </div>
            )}

            <Input.TextArea
              placeholder={intl.formatMessage({ id: "ApplicationList.projectMessaging.placeholder" })}
              value={inputMessage}
              onChange={(e) => setInputMessage(e.target.value)}
              className="TicketEditor-textarea"
            />

            <div className="TicketEditor-footer">
              <div className="TicketEditor-left">
                <Button
                  type="primary"
                  className="GmailSendButton"
                  onClick={sendMessage}
                  loading={isPending}
                >
                  {intl.formatMessage({ id: "forgotPassword.send" })}
                </Button>
              </div>

              <div className="TicketEditor-actions">
                <Upload
                  multiple
                  showUploadList={false}
                  beforeUpload={(file) => {
                    setPendingFiles((prev) => [...prev, file]);
                    return false;
                  }}
                >
                  <Button type="text" icon={<PaperClipOutlined />} />
                </Upload>

                <Upload
                  multiple
                  accept="image/*"
                  showUploadList={false}
                  beforeUpload={(file) => {
                    setPendingImages((prev) => [...prev, file]);
                    return false;
                  }}
                >
                  <Button type="text" icon={<PictureOutlined />} />
                </Upload>
              </div>
            </div>
          </div>

          <div className={fetchedMessages?.length > 0 ? "Messagerie-content-div" : "Messagerie-content-div-empty"}>
            <div className="Transparent-spiral" />
            <List
              dataSource={fetchedMessages || []}
              loading={isLoading}
              renderItem={(message: any, index: number) => (
                <List.Item key={index} className="ticket-message-container">
                  <Avatar
                    style={{
                      backgroundColor:
                        message.firstname === user?.firstname
                          ? "#005eb8"
                          : "#fe5442",
                    }}
                    icon={<UserOutlined />}
                    className="ticket-avatar"
                  />
                  <div className="ticket-message-content">
                    <div className="ticket-header">
                      <Text
                        strong
                      >{`${message.firstname} ${message.lastname}`}</Text>
                      <Text type="secondary" className="ticket-timestamp">
                        {getFormattedDate(
                          message.createdAt.date,
                          "DD/MM/YYYY HH:mm"
                        )}
                      </Text>
                    </div>
                    <div className="ticket-text">
                      <Text>{message.content}</Text>
                      {message.documents?.length > 0 && (
                        <div className="mt-2">
                          {message.documents.map((doc: any) => (
                            <div key={doc.id} className="mb-3">
                              <span
                                role="button"
                                tabIndex={0}
                                onClick={() => downloadmessageDocument(doc)}
                                onKeyDown={(e) => {
                                  if (e.key === "Enter" || e.key === " ") {
                                    downloadmessageDocument(doc);
                                  }
                                }}
                                className="clickable-link-text"
                              >
                                {doc.originFileName}
                              </span>
                            </div>
                          ))}
                        </div>
                      )}
                    </div>
                  </div>
                </List.Item>
              )}
            />
          </div>
        </Content>
      </Layout>
    </>
    
  );
};

export default Messagerie;
