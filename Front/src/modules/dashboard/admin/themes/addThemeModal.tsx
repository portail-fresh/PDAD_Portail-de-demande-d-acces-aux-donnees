"use client";
import { customizeRequiredMark } from "@/Idev/helpers/commun";
import { addTheme, updateTheme } from "@/services/themes";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { Modal, Form, Input, Typography, message, Button } from "antd";
import { useEffect } from "react";
import { useIntl } from "react-intl";

const { Title } = Typography;

const AddThemeModal: React.FC<AddThemeModalProps> = ({
  visible,
  onClose,
  themeToEdit,
  cohorteId,
}) => {
  const [form] = Form.useForm();
  const queryClient = useQueryClient();
  const intl = useIntl();

  const { mutate: submitTheme, isPending } = useMutation({
    mutationFn: async (data: any) => {
      if (themeToEdit) {
        return updateTheme(themeToEdit.id, data);
      } else {
        return addTheme(data);
      }
    },
    onSuccess: () => {
      message.success(
        intl.formatMessage({
          id: themeToEdit ? "theme.editSuccess" : "theme.addSuccess"
        })
      );
      queryClient.invalidateQueries({ queryKey: ["listtheme"] });
      form.resetFields();
      onClose();
    },
    onError: () => {
      message.error(intl.formatMessage({ id: "theme.saveError" }));
    },
  });

  useEffect(() => {
    if (!visible) return;
    // Reset form when modal opens
    if (themeToEdit) {
      form.setFieldsValue({
        name: themeToEdit.name || "",
        description: themeToEdit.description || "",
      });
    } else {
      form.resetFields();
    }
  }, [visible, themeToEdit]);

  const onFinish = (values: any) => {
    const payload = {
      ...values,
      cohortId: Number(cohorteId),
    };
    submitTheme(payload);
  };


  return (
    <Modal
      closable={true}
      maskClosable={true}
      open={visible}
      footer={null}
      onCancel={() => {
        form.resetFields();
        onClose();
      }}
      onOk={() => form.submit()}
      okText={themeToEdit ? intl.formatMessage({ id: "cohortDetails.button.edit" }) : intl.formatMessage({ id: "adminList.modaladdedit.button.submit" })}
      cancelText={intl.formatMessage({ id: 'categorieList.modaladdedit.button.cancel' })}
      confirmLoading={isPending}
      centered
    >
      <Title level={2}>
        {themeToEdit ? intl.formatMessage({ id: 'themesList.modaledit.title' }) : intl.formatMessage({ id: 'themesList.modaleadd.title' })}
      </Title>
      <Form
        requiredMark={customizeRequiredMark}
        form={form}
        layout="vertical"
        onFinish={onFinish}
      >
        <Form.Item
          name="name"
          label={intl.formatMessage({ id: 'categorieList.tableColumn.name' })}
          className="noPoint"
          rules={[
            {
              required: true,
              message: intl.formatMessage({ id: "form.nameRequired" }),
            },
          ]}
        >
          <Input placeholder={intl.formatMessage({ id: 'themesList.modaledit.name' })}
          />
        </Form.Item>

        <Form.Item name="description" label="Description">
          <Input placeholder={intl.formatMessage({ id: 'themesList.modaledit.description' })}
          />
        </Form.Item>
        <div className="d-flex justify-content-center gap-2 mt-3">
          <Button
            onClick={() => {
              form.resetFields();
              onClose();
            }}
          >
            {intl.formatMessage({ id: "categorieList.modaladdedit.button.cancel" })}
          </Button>
          <Button
            type="primary"
            className="standard-button"
            htmlType="submit" 
            loading={isPending}
          >
            {themeToEdit
              ? intl.formatMessage({ id: "cohortDetails.button.edit" })
              : intl.formatMessage({ id: "adminList.modaladdedit.button.submit" })}
          </Button>
        </div>
      </Form>
    </Modal>
  );
};

export default AddThemeModal;
